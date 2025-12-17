<?php

namespace App\Http\Controllers;

use App\Models\RedsModel;
use App\Models\UserLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class RedsModelController extends Controller
{

    private $route = 'reds-models';
    private $view = 'pages.reds-models';

    private $engineOptions = ['R' => 'R', 'Python' => 'Python', 'JavaScript' => 'JavaScript', 'Shell' => 'Shell'];

    protected function query(Request &$request)
    {
        if (!$request->sort_field) $request->sort_field = 'name';
        if (!$request->sort_direction) $request->sort_direction = 'desc';

        $sortField = $request->sort_field;
        $sortDirection = $request->sort_direction;

        $query = RedsModel::orderBy($sortField, $sortDirection);

        if ($request->name) {
            $query->where('name', 'ILIKE', "%{$request->name}%");
        }

        if($request->engine) {
            $query->where('engine', $request->engine);
        }

        return $query;
    }

    public function index(Request $request)
    {
        $request = search_persister($request);

        $query = $this->query($request);
        $data['route'] = $this->route;
        $data['engineOptions'] = $this->engineOptions;
        $data['listItems'] = $query->paginate(config('app.pagination')); 
        if ($request->ajax()) {
            return response()->json([
                'itemsHtml' => '' . view($this->view . '.list', $data),
                'paginationHtml' => '' . $data['listItems']->appends(request()->except('page'))->links(),
            ]);
        }

        UserLog::logMessage('viewed the list of models');

        return view($this->view . '.index', $data);
    }

    /**
     * Export the list of models
     *
     * @return void
     */
    public function export(Request $request) {

        $fields = [
            'ModelId' => 'id',
            'Name' => 'name',
            'Engine' => 'engine',
            'MainScript' => 'main_script',
        ];

        $request = search_persister($request,  md5('/' . $this->route));
        $query = $this->query($request);

        UserLog::logMessage('exported the list of modelws');

        exportCSV($this->route . '_export', $fields, $query);
    }

    /**
     * Show the form for creating a new user.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $data['route'] = $this->route;
        $data['engineOptions']  = ['' => 'Please select'] + $this->engineOptions;
        return view($this->view . '.create', $data);
    }

    private function validateData(Request $request, RedsModel $redsModel = null) {

        $validatedData = $request->validate([
            'name' => 'required',
            'engine' => 'required',
            'main_script' => 'required',
        ]);

        return $validatedData;
    }

    /**
     * Store a newly created model
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $validatedData = $this->validateData($request);
        $redsModel = RedsModel::create($validatedData);

        // ** TODO save the script
        // 2024-08-07 Note that model creation is not currently implemented

        UserLog::logMessage('created model ' . $redsModel->title);

        return redirect()->route($this->route . '.edit', $redsModel->id)
            ->with('success', 'Model created successfully.');
    }

    /**
     * Show the form for editing the specified user.
     *
     * @param  \App\Models\User  $user
     * @return \Illuminate\Http\Response
     */
    public function edit(RedsModel $redsModel)
    {
        $data['route'] = $this->route;
        $data['redsModel'] = $redsModel;
        $data['engineOptions'] = $this->engineOptions;

        $data['scripts'] = collect(Storage::disk('s3')->files('models/scripts/' . $redsModel->id))->mapwithKeys(function ($path) {
            $filename = pathinfo($path, PATHINFO_BASENAME);
            return [$filename => $filename];
        })->toArray();

        $data['archivedScripts'] = collect(Storage::disk('s3')->files('models/scripts/' . $redsModel->id . '/archive'))->mapwithKeys(function ($path) {
            $filename = pathinfo($path, PATHINFO_BASENAME);
            return [$filename => $filename];
        })->toArray();

        return view($this->view . '.edit', $data);
    }

    /**
     * Update the specified user in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\User  $user
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, RedsModel $redsModel)
    {
        $validatedData = $this->validateData($request, $redsModel);
        $redsModel->update($validatedData);

        UserLog::logMessage('updated model ' . $redsModel->title);

        return redirect()->route($this->route . '.edit', $redsModel->id)
            ->with('success', 'Model updated successfully.');
    }

    /**
     * Remove the specified model
     *
     * @param  \App\Models\User  $user
     * @return \Illuminate\Http\Response
     */
    public function destroy(User $user)
    {
        // Your code here
    }

    /**
     * Upload a model script
     *
     * @param  \App\Models\User  $user
     * @return \Illuminate\Http\Response
     */
    public function uploadScript(Request $request, RedsModel $redsModel)
    {
        $request->validate([
            'script' => 'required|file',
        ]);

        $path = 'models/scripts/' . $redsModel->id;
        $file = $request->file('script');
        $filename = $file->getClientOriginalName();

        // not valid if file already exists
        if (Storage::disk('s3')->exists($path . '/' . $filename)) {
            return redirect()->route($this->route . '.edit', $redsModel->id)
                ->with('upload-error', 'A script with the filename <b>' . $filename. '</b> already exists. Please try again.');
        }

        Storage::disk('s3')->putFileAs($path, $file, $filename);

        return redirect()->route($this->route . '.edit', $redsModel->id)
            ->with('upload-success', 'Script uploaded successfully. If it is the Main Script, select it from the dropdown and click Save.');
    }

    public function downloadScript(RedsModel $redsModel, $filename, $archived = false)
    {
        $path = 'models/scripts/' . $redsModel->id . '/' . $filename;
        if ($archived) {
            $path = 'models/scripts/' . $redsModel->id . '/archive/' . $filename;
        }

        if (Storage::disk('s3')->exists($path)) {

            $mimeType = 'text/plain';
            try {
                $mimeType = Storage::disk('s3')->mimeType($path);
            } catch (\Throwable $e) {
                // just make sure we continue
            }

            return Storage::disk('s3')->download($path, $filename, ['Content-Type' => $mimeType]);
        }

        return redirect()->route($this->route . '.edit', $redsModel->id)
                         ->with('upload-error', 'File not found.');
    }

    public function downloadArchivedScript(RedsModel $redsModel, $filename)
    {
        return $this->downloadScript($redsModel, $filename, true);
    }

    /**
     * Archive a model script
     *
     * @param  \App\Models\User  $user
     * @return \Illuminate\Http\Response
     */
    public function archiveScript(Request $request, RedsModel $redsModel)
    {

        $path = 'models/scripts/' . $redsModel->id;
        $filename = $request->filename;

        if (Storage::disk('s3')->exists($path . '/' . $filename)) {
            // Move the existing file to archive folder
            $archivePath = $path . '/archive/' . $filename;
            Storage::disk('s3')->move($path . '/' . $filename, $archivePath);
        }

        return redirect()->route($this->route . '.edit', $redsModel->id)
            ->with('archive-success', 'Script archived successfully. View it in the Archive section.');
    }

    /**
     * uploadDailyBuild
     * 
     * Api endpoint to upload a script for daily model build
     *
     * @param  Request $request
     * @param  RedsModel $redsModel
     * @return \Illuminate\Http\Response
     */
    public function uploadDailyBuild(Request $request, RedsModel $redsModel) {

        /* test with postman or curl
        curl -X POST \
            -F "token=your_token" \
            -F "script=@/path/to/your/script.R" \
            http://your-domain.com/api/reds-model/1/upload-daily-build

            curl --ssl-no-revoke -X POST -F "token={replace}" -F "script=@D:\Websites\KLAMS\dev\r_service\r_scripts\test-script.R" https://klams.dv:8080/api/reds-model/1/upload-daily-build
        */
        try {

            $token = env('API_SECRET_TOKEN');
            
            $validator = validator($request->all(), [
                'token' => 'required|in:' . $token,
                'script' => 'required|file',
            ]);

            if ($validator->fails()) {
                
                return response()->json(['error' => $validator->errors()->first()], 422);
            }

            $path = 'models/scripts/' . $redsModel->id;
            $file = $request->file('script');
                
            $filename = $file->getClientOriginalName();
            $timestamp = now()->format('YmdHis');
            $backupName = 'archive/' . $filename . '.' . $timestamp; // 2025-06-04 put the backup in an archive folder
    
            // backup the current one
            if (Storage::disk('s3')->exists($path . '/' . $filename)) {
                Storage::disk('s3')->move($path . '/' . $filename, $path . '/' . $backupName);
            }

            // upload the new one
            Storage::disk('s3')->putFileAs($path, $file, $filename);
        
            return response()->json(['status' => 'success']);
            
        } catch (\Throwable $e) {

            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

}
