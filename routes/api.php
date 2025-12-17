<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\GardenApiController;
use App\Http\Controllers\Api\MailApiController;
use App\Http\Controllers\RedsModelController; // note not in api folder 
use App\Http\Controllers\GardenCellingController; // note not in api folder 

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/


/*
 * Routes for the Garden Reds API
 * 2024-06-07 10:34:51
 */

Route::prefix('garden')->middleware(['cors'])->group(function () {
    Route::put('/{guid}', [GardenApiController::class, 'putGarden']);
    //Route::get('/{guid}', [GardenApiController::class, 'getGarden']);
    //Route::post('/store', function () { echo "jhklj"; });
    Route::post('/submit-email', [GardenApiController::class, 'submitEmailAddress']);
    Route::post('/confirm-email', [GardenApiController::class, 'confirmEmailAddress']);
    Route::post('/log', [GardenApiController::class, 'postLog']);
    Route::post('/log-referrer', [GardenApiController::class, 'postLogReferrer']);
    Route::post('/run-model', [GardenApiController::class, 'postRunModel']);
    Route::get('/model-result/{jobGuid}', [GardenApiController::class, 'getModelResult']);
});



/*
 * Routes for the SES/SNS Mail devivery API
 * 2024-06-26 15:13    
 */
Route::prefix('mail')->group(function () {
    Route::post('/', [MailApiController::class, 'handleMail']);
});


/*
* Routes for REDS model API
* 2025-05-13
*/
Route::prefix('reds-model')->group(function () {
    Route::post('{redsModel}/upload-daily-build', [RedsModelController::class, 'uploadDailyBuild'])->name('reds-models.upload-daily-build');
});

/*
 * Routes for the Garden Cellings API
 * 2024-06-07 10:34:51
 */
Route::prefix('garden-cellings')->group(function () {
    Route::post('/daily-build', [GardenCellingController::class, 'dailyBuild'])->name('garden-cellings.daily-build');
});
