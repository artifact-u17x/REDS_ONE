<?php
namespace App\Http\Controllers;

use App\Models\GardenCelling;
use App\Models\UserLog;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Artisan;

class GardenCellingController extends Controller
{
    private $route = 'garden-cellings';
    private $view = 'pages.garden-cellings';

    protected function query(Request &$request)
    {
        if (!$request->sort_field) $request->sort_field = 'id';
        if (!$request->sort_direction) $request->sort_direction = 'desc';

        $sortField = $request->sort_field;
        $sortDirection = $request->sort_direction;

        $query = GardenCelling::select('garden_cellings.*')
            ->withCount('gardens')
            ->orderBy($sortField, $sortDirection);

        if ($request->guid) {
            $query->where('guid', 'ILIKE', "%{$request->guid}%");
        }

        if ($request->daily_build !== null) {
            $query->where('daily_build', $request->daily_build);
        }

        if($request->date_from) {
            $query->where('created_at', '>=', $request->date_from);
        }

        if($request->date_to) {
            $query->where('created_at', '<', Carbon::parse($request->date_to)->addDays(1));
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        return $query;
    }

    public function index(Request $request)
    {
        $request = search_persister($request);

        $query = $this->query($request);
        $data['route'] = $this->route;
        $data['listItems'] = $query->paginate(config('app.pagination'));
       
        if ($request->ajax()) {
            return response()->json([
                'itemsHtml' => '' . view($this->view . '.list', $data),
                'paginationHtml' => '' . $data['listItems']->appends(request()->except('page'))->links(),
            ]);
        }

        $data['statusOptions'] = GardenCelling::select('status')->distinct()->orderBy('status')->pluck('status', 'status');
        $data['dailyBuildOptions']  = ['0' => 'No', '1' => 'Yes'];

        UserLog::logMessage('viewed the list of garden cellings');

        return view($this->view . '.index', $data);
    }

    /**
     * Export the list 
     *
     * @return void
     */
    public function export(Request $request) {

        $fields = [
            'CellingId' => 'id',
            'GUID' => 'guid',
            'DailyBuild' => 'dailybuild',
            'TotalGardens' => 'gardens_count',
            'CellingTime' => 'created_at',
            'Status' => 'status',
        ];

        $request = search_persister($request,  md5('/' . $this->route));
        $query = $this->query($request);

        UserLog::logMessage('exported the list garden cellings');

        exportCSV($this->route . '_export', $fields, $query);
    }

    public function checkStatus() 
    {
        $oneHourAgo = Carbon::now()->subHour();
        $cellings = GardenCelling::where('updated_at', '>=', $oneHourAgo)
                    ->get(['id', 'status']);
        return response()->json($cellings);
    }

    public function download($id)
    {
        $gardenCelling = GardenCelling::findOrFail($id);

        // Assuming the filename is stored in the `guid` attribute
        $filename = 'garden-celling-' . $gardenCelling->guid . '.zip';
        $filepath = 'garden-cellings/' . $filename;

        // Check if the file exists in the S3 bucket
        if (!Storage::disk('s3')->exists($filepath)) {
            return redirect()->back()->with('error', 'File not found.');
        }


        return Storage::disk('s3')->download($filepath, $filename, [
            "Content-Type" => "application/zip",
            "Content-Disposition" => "attachment; filename=\"$filename\"",
        ]);
    }

    public function runDailyBuild(Request $request)
    {
        try {
            // Run the Artisan command
            Artisan::call('garden:cellularise-for-daily-model-build');

            // Log the initiation of the daily build process
            UserLog::logMessage('initiated the daily build process');

            return $this->index($request);

        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed to initiate daily build.', 'error' => $e->getMessage()], 500);
        }
    }

    public function dailyBuild(Request $request)
    {
        $token = env('API_SECRET_TOKEN');
        if ($request->input('token') !== $token) {
            return response()->json(['message' => 'Invalid token'], 403);
        }

        // get the most recent daily build and download it
        $dailyBuild = GardenCelling::where('daily_build', 1)
            ->orderBy('created_at', 'desc')
            ->first();

        if ($dailyBuild) {
            return $this->download($dailyBuild->id);
        } else {
            return response()->json(['message' => 'No celling found with daily_build = 1'], 404);
        }
    }

    
}