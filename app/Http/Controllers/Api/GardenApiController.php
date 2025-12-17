<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Support\Str;

use App\Models\Garden;
use App\Models\GardenLog;
use App\Models\GardenEmailToken;
use App\Notifications\ConfirmGardenEmail;
use App\Jobs\SparrowSuitabilityJob;
use App\Jobs\HumanLifeSavedJob;
use App\Models\RedsModelSession;
use App\Traits\ThirdPartyDataFunctions;

class GardenApiController extends Controller
{
    use ThirdPartyDataFunctions;

    public function putGarden(Request $request, $guid)
    {
        try {

            $validator = validator($request->all(), [
                'gardenGuid' => 'required|uuid',
                // not there at the beginning 'mapData' => 'required|array',
                // might not be there 'layerMetadata' => 'required|array',
                'privacy' => 'required',
                'realness' => 'required',
            ]);

            if ($validator->fails()) {
                return response()->json(['message' => 'Invalid data send', 'details' => $validator->errors(),], 422);
            }

            $country = $this->getCountry(json_encode($request->mapData));

            $garden = Garden::updateOrCreate(
                ['guid' =>  $request->gardenGuid],
                [
                    'map_data' => json_encode($request->mapData),
                    'country' => $country,
                    'privacy' => $request->privacy,
                    'realness' => $request->realness,
                ],
            );

            // in order for the full cellularisation to be rebuilt
            if ($garden->full_cellularisation_status != 'queued') {
                $garden->update(['full_cellularisation_status' => 'pending']);
            }

            if(isset($request->layerMetadata)) {
                $garden->update([
                    'layer_metadata' => json_encode($request->layerMetadata), 
                ]);
            }

            // note that device_data gets stored but does not get passed back to the client on load
            if(isset($request->deviceData)) {
                $garden->update([
                    'device_data' => json_encode($request->deviceData), 
                ]);
            }

            if(isset($request->skin)) {
                $garden->update([
                    'skin' => $request->skin,
                ]);
            }

            if(isset($request->bottomMenuButtonsClicked)) {
                $garden->update([
                    'bottom_menu_buttons_clicked' => $request->bottomMenuButtonsClicked,
                ]);
            }

            if(isset($request->edition)) {
                $garden->update([
                    'edition' => $request->edition,
                ]);
            }

            if(isset($request->progressMarkers)) {
                $garden->update([
                    'progress_markers' => $request->progressMarkers,
                ]);
            }

            if(isset($request->tasksCompleted)) {
                $garden->update([
                    'tasks_completed' => $request->tasksCompleted,
                ]);
            }

            return response()->json(['message' => 'Garden stored successfully'], 200);
        } catch (\Throwable $e) {

            throw new HttpException(500, $e->getMessage()); // pleasingly throws the error as JSON
        }
    }

    public function postLog(Request $request)
    {
        try {
            $validator = validator($request->all(), [
                'gardenGuid' => 'required|uuid',
                'event' => 'required',
                'loggedAt' => 'required|date'
            ]);

            if ($validator->fails()) {
                return response()->json(['message' => 'Invalid data send', 'details' => $validator->errors(),], 422);
            }

            $appLog = GardenLog::create([
                'garden_guid' => $request->gardenGuid,
                'event' => $request->event,
                'details' => $request->details,
                'logged_at' => $request->loggedAt
            ]);

            return response()->json(['message' => 'Event logged successfully'], 201);
        } catch (\Throwable $e) {

            throw new HttpException(500, $e->getMessage()); // pleasingly throws the error as JSON
        }
    }

    public function postLogReferrer(Request $request)
    {
        try {
            $validator = validator($request->all(), [
                'gardenGuid' => 'required|uuid',
            ]);

            if ($validator->fails()) {
                return response()->json(['message' => 'Invalid data send', 'details' => $validator->errors(),], 422);
            }

            $garden = Garden::where('guid', $request->gardenGuid)->first();
            if(!$garden) {
                throw new HttpException(500, 'Unknown garden GUID.');
            }

            if(isset($request->referrerQuerystring)) {
                $garden->referrer_querystring = $request->referrerQuerystring;

                // Extract the ?prolificid parameter from the querystring
                parse_str(parse_url($request->referrerQuerystring, PHP_URL_QUERY), $queryParams);
                if (isset($queryParams['prolificid'])) {
                    $garden->prolific_id = $queryParams['prolificid'];
                }
            }

            if(isset($request->source)) {
                $garden->source = $request->source;
            }

            $garden->save();

            return response()->json(['message' => 'Referrer logged successfully'], 201);
        } catch (\Throwable $e) {

            throw new HttpException(500, $e->getMessage()); // pleasingly throws the error as JSON
        }
    }

    public function submitEmailAddress(Request $request)
    {
        // the first stage in the gardenREDS Save and Load (Register and Retrieve) processes

        try {

            // note that only return the first validation message
            // uid is a system failure, emailaddress is a user failure

            // 2025-02-07 Large possibly breaking change
            // The email field is no longer unique, as it is now possible to have multiple gardens with the same email address
            // the key for loading is the "confirmed" status
            // but have to watch out for having two email tokens available for different gardens with the same email address

            $validator = validator($request->all(), [
                'gardenGuid' => 'required|uuid',
                'emailAddress' => 'required|email',
                'isSave' => 'required|boolean',
            ], [
                'emailAddress.required' => 'email-required',
                'emailAddress.email' => 'email-invalid',
            ]);

            if ($validator->fails()) {

                $error = $validator->errors()->first();
                if (strpos($error, 'email-') === 0) { //if its an email error, return as validation. Otherwise system error and 500
                    return response()->json(['error' => $error], 422);
                } else {
                    throw new HttpException(500, $error);
                }
            }

            // the current garden, which will be replaced if the load process works
            $garden = Garden::where('guid', $request->gardenGuid)->first();
            if(!$garden) {
                throw new HttpException(500, 'Unknown garden GUID.');
            }

            // check if specified email address already confirmed for this garden 
            if($garden->email === $request->emailAddress && $garden->email_status === 'confirmed') {
                return response()->json(['error' => 'email-confirmed'], 422);
            }

            // get the garden with the email address that is confirmed, to check if it already exists on another garden (saving)
            // or if it does not exist at all (loading)
            $gardenEmailToken = null;
            $emailGarden = Garden::where('email', $request->emailAddress)->where('email_status', 'confirmed')->first();
            if(!$emailGarden) { 
                // no confirmed email garden found
                if($request->isSave) { 
                    // saving
                    $garden->update([ // update the garden with the new email under all circumstances. This will not do so if this is the email garden or the address already exists (emailGarden exists)
                        'email' => $request->emailAddress,
                        'email_status' => 'unconfirmed' 
                    ]);

                    // remove any tokens that have this same email address but a different garden guid, as otherwise it would be possible to confirm two gardens with the same email address
                    GardenEmailToken::where('email', $request->emailAddress)->where('garden_id', '!=', $garden->id)->delete();

                    $gardenEmailToken = GardenEmailToken::where('garden_id', $garden->id)->first(); // for saving we are interested in the token with the garden
                }
                else {
                   // loading
                   return response()->json(['error' => 'garden-not-found'], 422);
                }
            }
            else {
                // confirmed email garden found
                if($request->isSave) { // if save and already a garden ...
                    // saving
                    return response()->json(['error' => 'email-exists'], 422);
                }
                else {
                    // loading
                    $garden = $emailGarden; // for loading we are interested in the garden with the email address
                    $gardenEmailToken = GardenEmailToken::where('email', $request->emailAddress)->first(); // for loading we are interested in the token with the email
                }
            }

            $token = 'unknown';
            if(!$gardenEmailToken) {
    
                $token = Str::uuid();
                $gardenEmailToken = GardenEmailToken::create([
                    'garden_id' => $garden->id,
                    'email' => $request->emailAddress,
                    'email_confirmation_token' => $token,
                ]);
            }
            else {
                // reuse any tokens with the same email address or garden
                $gardenEmailToken->update([
                    'email' => $request->emailAddress,
                    'garden_id' => $garden->id, 
                ]);
                $token = $gardenEmailToken->email_confirmation_token;
            }
    
            // Send the token via email
            $url = config('app.garden_domain') . '/confirm-' . ($request->isSave ? 'save' : 'load') . '?t=' . $token;
            $gardenEmailToken->notify(new ConfirmGardenEmail($url, $request->isSave));

            return response()->json(['success' => true], 201);

        } catch (\Throwable $e) {

            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function confirmEmailAddress(Request $request)
    {
        // second stage of the gardenREDS Save or Load (Register and Retrieve) processes

        try {

            $validator = validator($request->all(), [
                'token' => 'required|uuid',
                'isSave' => 'required|boolean',
            ]);

            if ($validator->fails()) {
            
                return response()->json(['error' => $validator->errors()->first()], 422);
            }

            // retrieve the token
            $gardenEmailToken = GardenEmailToken::where('email_confirmation_token', $request->token)->first();
            if(!$gardenEmailToken) {
                return response()->json(['error' => 'unknown-token'], 422);
            }

            $email = $gardenEmailToken->email;

            // update the garden
            $garden = Garden::find($gardenEmailToken->garden_id);
            if($request->isSave && $garden) {
                $garden->update([
                    'email_status' => 'confirmed',
                ]);
            }

            // 2024-10-04 on load the link can be reused for demoing purposes
            /// TODO remove this condition once the requirement is removed
            if ($request->isSave) {
                $gardenEmailToken->delete();
            }
            
            return response()->json([
                'success' => true, 
                'email' => $email, 
                'gardenGuid' => $garden->guid, 
                'mapData' => $garden->map_data, 
                'layerMetadata' => $garden->layer_metadata, 
                'privacy' => $garden->privacy, 
                'realness' => $garden->realness, 
                'skin' => $garden->skin, 
                'bottomMenuButtonsClicked' => $garden->bottom_menu_buttons_clicked,
                'edition' => $garden->edition,                
                'progressMarkers' => $garden->progress_markers,
                'tasksCompleted' => $garden->tasks_completed,
            ], 201);

        } catch (\Throwable $e) {

            return response()->json(['message' => $e->getMessage()], 500);
        }

    }

    public function postRunModel(Request $request)
    {
        try {

            // different to the above functions, validation has json consistent with the trapped error 

            $validator = validator($request->all(), [
                'redsModel' => 'required',
                'gardenGuid' => 'required|uuid',
            ]);

            if ($validator->fails()) {

                return response()->json(['message' => $validator->errors()->first()], 422);
            }

            // retrieve the garden
            $garden = Garden::where('guid', $request->gardenGuid)->first();
            if(!$garden) {
                return response()->json(['message' => 'unknown-garden-guid'], 422);
            }

            // run the models

            $redsModelJob = null;
            switch($request->redsModel) {
                case 'sparrow-suitability':
                    $redsModelJob = new SparrowSuitabilityJob($garden->id, false);
                    break;
                case 'sparrow-suitability-impact':
                    $redsModelJob = new SparrowSuitabilityJob($garden->id, true);
                    break;
                case'human-life-saved':
                    $redsModelJob = new HumanLifeSavedJob($garden->id, false);
                    break;
                case'human-life-saved-impact':
                    $redsModelJob = new HumanLifeSavedJob($garden->id, true);
                    break;
                default:
                    return response()->json(['message' => 'unknown-model'], 422);
            }

            dispatch($redsModelJob);

            // return the GardenLifeModelSession id
            return response()->json(['success' => true, 'jobId' =>  $redsModelJob->jobGuid], 201);

        } catch (\Throwable $e) {
            return response()->json(['message' => (string)$e], 500);
        }
    }

    public function getModelResult(Request $request, $jobGuid)
    {
        try {

            $redsModelSession = RedsModelSession::where('guid', $jobGuid)->first();
            if(!$redsModelSession) {
                return response()->json(['message' => 'unknown-job-guid'], 422);
            }

            return response()->json(['success' => true, 'status' => $redsModelSession->status, 'resultValue' => $redsModelSession->result_value, 'resultMap' => $redsModelSession->result_map], 200);

        } catch (\Throwable $e) {
            return response()->json(['message' => (string)$e], 500);
        }
    }
}
