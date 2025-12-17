<?php
namespace App\Http\Controllers;

use App\Models\Garden;
use App\Models\GardenLog;
use App\Models\GardenCelling;
use App\Models\UserLog;
use App\Jobs\GardenCellingJob;
use App\Traits\ThirdPartyDataFunctions;

use Illuminate\Http\Request;
use Carbon\Carbon;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GardenController extends Controller
{
    use ThirdPartyDataFunctions;

    private $route = 'gardens';
    private $view = 'pages.gardens';

    protected function query(Request &$request)
    {
        if (!$request->sort_field) $request->sort_field = 'id';
        if (!$request->sort_direction) $request->sort_direction = 'desc';

        $sortField = $request->sort_field;
        $sortDirection = $request->sort_direction;

        $query = Garden::selectRaw("*, 
        device_data->>'deviceType' AS device_type,
        COALESCE(
            CASE
            WHEN json_typeof(map_data->'features') = 'array' THEN json_array_length(map_data->'features')
            ELSE 0
            END, 0) as features_count,
        (SELECT count(*) FROM garden_logs WHERE garden_logs.garden_guid = gardens.guid) as logs_count,
        CASE
            WHEN email_status = 'unconfirmed' THEN '(' || email || ')'
            ELSE email
        END as email_display");
        $query->orderBy($sortField, $sortDirection);

        if ($request->garden_guid) {
            $query->where('guid', 'ILIKE', "%{$request->garden_guid}%");
        }

        if ($request->email) {
            $query->where('email', 'ILIKE', "%{$request->email}%");
        }

        if ($request->prolific_id) {
            $query->where('prolific_id', 'ILIKE', "%{$request->prolific_id}%");
        }

        if($request->updated_at_from) {
            $query->where('updated_at', '>=', $request->updated_at_from);
        }

        if($request->updated_at_to) {
            $query->where('updated_at', '<', Carbon::parse($request->updated_at_to)->addDays(1));
        }

        if ($request->edition) {
            $query->where('edition', $request->edition);
        }

        if ($request->privacy) {
            $query->where('privacy', $request->privacy);
        }

        /* depracacted
        if ($request->skin) {
            $query->where('skin', $request->skin);
        }
        */

        if ($request->realness) {
            $query->where('realness', $request->realness);
        }

        if ($request->map_exists) {
            $query->whereRaw("CASE 
                WHEN json_typeof(map_data) = 'object' 
                AND COALESCE(json_array_length(map_data->'features'), 0) > 0 
                THEN 'yes' 
                ELSE 'no' 
            END = '" . $request->map_exists . "'");
        }

        if($request->source) {
            $query->where('source', 'ILIKE', "%{$request->source}%");
        }

        if($request->device_type) {
            $query->whereRaw("device_data->>'deviceType' = '" . $request->device_type . "'");
        }

        if ($request->country) {
            $query->where('country', $request->country);
        }

        return $query;
    }

    public function index(Request $request)
    {
        $request = search_persister($request);

        $query = $this->query($request);
        $data['route'] = $this->route;
        $data['listItems'] = $query->paginate(config('app.pagination')); 
        $data['editionOptions']  = Garden::select('edition')->distinct()->orderBy('edition')->pluck('edition', 'edition');
        $data['privacyTypes']  = ['private' => 'Private', 'scientists' => 'Scientists', 'wider' => 'Wider'];
        $data['realnessTypes']  = ['real' => 'Real', 'testing' => 'Testing'];
        // deprecated $data['skinTypes']  = ['science' => 'Science', 'no-science' => 'No Science'];
        $data['mapExistsTypes']  = ['yes' => 'Yes', 'no' => 'No'];
        $data['deviceTypes']  = ['desktop' => 'Desktop', 'mobile' => 'Mobile', 'tablet' => 'Tablet'];
        $data['countryTypes'] = Garden::select('country')->distinct()->orderBy('country')->pluck('country', 'country');
        if ($request->ajax()) {
            return response()->json([
                'itemsHtml' => '' . view($this->view . '.list', $data),
                'paginationHtml' => '' . $data['listItems']->appends(request()->except('page'))->links(),
            ]);
        }

        UserLog::logMessage('viewed the list of gardens');

        return view($this->view . '.index', $data);
    }

    /**
     * Export the list 
     *
     * @return void
     */
    public function export(Request $request) {

        $fields = [
            'GardenId' => 'id',
            'GardenGuid' => 'guid',
            'Email' => 'email_display',
            'ProlificId' => 'prolific_id',
            'Created' => 'created_at',
            'Updated' => 'updated_at',
            'Edition' => 'edition',
            'Privacy' => 'privacy',
            'Realness' => 'realness',
            /* depracated'Skin' => 'skin', */
            'TotalFeatures' => 'features_count',
            'TotalLogs' => 'logs_count',
            'Source' => 'source',
            'Country' => 'country',
            'DeviceType' => 'device_type',
            'ReferrerQueryString' => 'referrer_querystring',
        ];

        $request = search_persister($request,  md5('/' . $this->route));
        $query = $this->query($request);

        UserLog::logMessage('exported the list of gardens');

        exportCSV($this->route . '_export', $fields, $query);
    }

    protected function logQuery(Request &$request, $guid)
    {
        if (!$request->sort_field) $request->sort_field = 'id';
        if (!$request->sort_direction) $request->sort_direction = 'desc';

        $sortField = $request->sort_field;
        $sortDirection = $request->sort_direction;

        $query = GardenLog::orderBy($sortField, $sortDirection);
        $query->where('garden_guid', $guid);

        if($request->date_from) {
            $query->where('logged_at', '>=', $request->date_from);
        }

        if($request->date_to) {
            $query->where('logged_at', '<', Carbon::parse($request->date_to)->addDays(1));
        }

        if ($request->event) {
            $query->where('event', $request->event);
        }

        if ($request->details) {
            $query->where('details', 'ILIKE', "%{$request->details}%");
        }

        return $query;
    }

    public function show(Request $request, $id)
    {
        $request = search_persister($request);
        $garden = Garden::findOrFail($id);

        $data['route'] = $this->route;
        $data['garden'] = $garden;

        $query = $this->logQuery($request, $garden->guid);
        $data['listItems'] = $query->paginate(20);

        if ($request->ajax()) {
            return response()->json([
                'itemsHtml' => '' . view($this->view . '.log-list', $data),
                'paginationHtml' => '' . $data['listItems']->appends(request()->except('page'))->links(),
            ]);
        }

        $data['eventTypes']  = GardenLog::where('garden_guid', $garden->guid)->select('event')->orderBy('event')->pluck('event', 'event');
        $data['buildingsData'] = $this->getOpenOsBuildings($garden->map_data);   // get the building data from the buildings table
        $data['latLon'] = $this->getLatLon($garden->map_data);   // get the lat lon data for the garden

        UserLog::logMessage('viewed garden ' . $garden->guid);

        return view($this->view . '.show', $data);
    }

    /**
     * Build model input-type cells for the gardens
     *
     * @return void
     */
    public function build_cells(Request $request, $dailyBuild = 0) {
 
        if($dailyBuild < 1) { // dont persist the search request if we are doing a daily build
            $request = search_persister($request,  md5('/' . $this->route));    
        }
        $query = $this->query($request);

        UserLog::logMessage('celled the map data for the filtered gardens');

        $gardenCount = $query->count();
        if($gardenCount > 50) {
            return redirect()->route($this->route . '.index')->with('error', 'You can only cell data for up to 50 gardens at a time');
        }

        $gardenCelling = GardenCelling::create([
            'status' => 'pending',
            'guid' => Str::uuid(),
            'user_id' => Auth::check() ? Auth::user()->id : null,
            'daily_build' => $dailyBuild,
        ]);

        // add the gardens in the $query to the $gardenCelling object 
        $gardenCelling->gardens()->attach($query->pluck('id'));

        // dispatch a job to process the celling
        $gardenCellingJob = new GardenCellingJob($gardenCelling->id);
        dispatch($gardenCellingJob);

        // display a message on the screen
        return redirect()->route('garden-cellings.index')->with('success', 'When the data has been processed, you can download it from the list below');

    }

}