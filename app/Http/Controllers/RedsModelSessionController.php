<?php
namespace App\Http\Controllers;

use App\Models\RedsModelSession;
use App\Models\RedsModel;
use App\Models\UserLog;
use App\Traits\ThirdPartyDataFunctions;

use Illuminate\Http\Request;
use Carbon\Carbon;

class RedsModelSessionController extends Controller
{
    use ThirdPartyDataFunctions;
    
    private $route = 'reds-model-sessions';
    private $view = 'pages.reds-model-sessions';

    protected function query(Request &$request)
    {
        if (!$request->sort_field) $request->sort_field = 'id';
        if (!$request->sort_direction) $request->sort_direction = 'desc';

        $sortField = $request->sort_field;
        $sortDirection = $request->sort_direction;

        $query = RedsModelSession::join('reds_models', 'reds_model_sessions.reds_model_id', '=', 'reds_models.id')
            ->join('gardens', 'reds_model_sessions.garden_id', '=', 'gardens.id')
            ->orderBy($sortField, $sortDirection)
            ->select('reds_model_sessions.*', 'reds_models.name as reds_model_name', 'gardens.guid as garden_guid');

        if ($request->reds_model_id) {
            $query->where('reds_models.id', $request->reds_model_id);
        }

        if ($request->garden_guid) {
            $query->where('gardens.guid', 'ILIKE', "%{$request->garden_guid}%");
        }

        if($request->updated_at_from) {
            $query->where('reds_model_sessions.updated_at', '>=', $request->updated_at_from);
        }

        if($request->updated_at_to) {
            $query->where('reds_model_sessions.updated_at', '<', Carbon::parse($request->updated_at_to)->addDays(1));
        }

        if ($request->status) {
            $query->where('reds_model_sessions.status', $request->status);
        }

        return $query;
    }

    public function index(Request $request)
    {
        $request = search_persister($request);

        $query = $this->query($request);
        $data['route'] = $this->route;
        $data['listItems'] = $query->paginate(config('app.pagination')); 

        $data['redsModelTypes']  = RedsModel::orderBy('name')->pluck('name', 'id');
        $data['statusTypes']  = ['pending' => 'Pending', 'processing' => 'Processing', 'failed' => 'Failed', 'completed' => 'Completed'];
        if ($request->ajax()) {
            return response()->json([
                'itemsHtml' => '' . view($this->view . '.list', $data),
                'paginationHtml' => '' . $data['listItems']->appends(request()->except('page'))->links(),
            ]);
        }

        UserLog::logMessage('viewed the list of REDS model sessions');

        return view($this->view . '.index', $data);
    }

    /**
     * Export the list 
     *
     * @return void
     */
    public function export(Request $request) {

        $fields = [
            'RedsSessionId' => 'id',
            'Model' => 'redsModel->name',
            'GardenGuid' => 'garden->guid',
            'Created' => 'created_at',
            'Updated' => 'updated_at',
            'Status' => 'status',
        ];

        $request = search_persister($request,  md5('/' . $this->route));
        $query = $this->query($request);

        UserLog::logMessage('exported the list of REDS model sessions');

        exportCSV($this->route . '_export', $fields, $query);
    }

    public function show(Request $request, $id)
    {
        $item = RedsModelSession::findOrFail($id);

        $data['route'] = $this->route;
        $data['redsModelSession'] = $item;
        $data['buildingsData'] = $this->getOpenOsBuildings($item->map_data);   // get the building data from the buildings table
        $data['latLon'] = $this->getLatLon($item->map_data);   // get the lat lon data from the map data

        /* TODO this is a hack. We really must store the model name passed in */
        $modelName = \Illuminate\Support\Str::kebab($item->redsModel->name);
        if (!empty($item->input_parameters)) {
            if (is_string($item->input_parameters)) {
                $decodedInputParameters = json_decode($item->input_parameters, true);
            }
            if ($decodedInputParameters['impact'] === true) {
                $modelName .= '-impact';
            }
        }
        $data['model'] = $modelName;

        UserLog::logMessage('viewed REDS model session ' . $item->id);

        return view($this->view . '.show', $data);
    }
    

}