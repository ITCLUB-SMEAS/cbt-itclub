<?php

namespace App\Actions\Cbt;

use App\Models\Grade;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExamDeviceLockAction
{
    public function ensureAllowed(Request $request, Grade $grade): bool
    {
        if ($grade->end_time !== null) {
            return true;
        }

        return DB::transaction(function () use ($request, $grade): bool {
            $lockedGrade = Grade::whereKey($grade->id)->lockForUpdate()->firstOrFail();

            if ($lockedGrade->end_time !== null) {
                $grade->setRawAttributes($lockedGrade->getAttributes(), true);

                return true;
            }

            $sessionId = $request->session()->getId();

            if (blank($lockedGrade->locked_session_id)) {
                $lockedGrade->locked_session_id = $sessionId;
                $lockedGrade->locked_ip_address = $request->ip();
                $lockedGrade->locked_user_agent = (string) $request->userAgent();
                $lockedGrade->locked_at = now();
                $lockedGrade->save();

                $grade->setRawAttributes($lockedGrade->getAttributes(), true);

                return true;
            }

            $grade->setRawAttributes($lockedGrade->getAttributes(), true);

            return hash_equals($lockedGrade->locked_session_id, $sessionId);
        }, attempts: 3);
    }
}
