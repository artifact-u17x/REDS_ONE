<?php
namespace App\Http\Controllers;

use App\Models\GardenLog;
use App\Models\UserLog;
use Illuminate\Http\Request;
use Carbon\Carbon;

class GardenLogController extends Controller
{
    private $route = 'garden-logs';
    private $view = 'pages.garden-logs';

    protected function query(Request &$request)
    {
        if (!$request->sort_field) $request->sort_field = 'id';
        if (!$request->sort_direction) $request->sort_direction = 'desc';

        $sortField = $request->sort_field;
        $sortDirection = $request->sort_direction;

        $query = GardenLog::orderBy($sortField, $sortDirection);

        if ($request->garden_guid) {
            $query->where('garden_guid', 'ILIKE', "%{$request->garden_guid}%");
        }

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

        $data['eventTypes']  = GardenLog::select('event')->distinct()->orderBy('event')->pluck('event', 'event');

        UserLog::logMessage('viewed the garden log');

        return view($this->view . '.index', $data);
    }

    /**
     * Export the list 
     *
     * @return void
     */
    public function export(Request $request) {

        $fields = [
            'LogId' => 'id',
            'GardenGUID' => 'garden_guid',
            'LogTime' => 'logged_at',
            'Event' => 'event',
            'Details' => 'details',
        ];

        $request = search_persister($request,  md5('/' . $this->route));
        $query = $this->query($request);

        UserLog::logMessage('exported the garden log');

        exportCSV($this->route . '_export', $fields, $query);
    }

 
}