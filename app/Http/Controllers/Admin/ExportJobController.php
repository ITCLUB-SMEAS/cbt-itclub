<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExportJob;
use Illuminate\Support\Facades\Storage;

class ExportJobController extends Controller
{
    public function download(ExportJob $exportJob)
    {
        abort_unless($exportJob->user_id === auth()->id() || auth()->user()->hasAdminRole('admin', 'super_admin'), 403);
        abort_unless($exportJob->isFinished(), 404);
        abort_unless(Storage::disk($exportJob->disk)->exists($exportJob->path), 404);

        return Storage::disk($exportJob->disk)->download($exportJob->path, $exportJob->filename);
    }
}
