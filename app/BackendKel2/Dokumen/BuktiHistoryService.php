<?php

namespace App\BackendKel2\Dokumen;

use App\BackendKel2\Workflow\Timeline as WorkflowTimeline;
use App\Models\BuktiHistory;
use App\Models\Dokumen;
use App\Models\Timeline;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

class BuktiHistoryService
{
    public function catatBukti(Dokumen $dokumen, Timeline|WorkflowTimeline $timeline): BuktiHistory
    {
        if ($dokumen->id_kegiatan === null || (int) $dokumen->id_kegiatan !== (int) $timeline->id_kegiatan) {
            throw ValidationException::withMessages([
                'id_dokumen' => 'Dokumen bukti harus berasal dari kegiatan timeline yang sama.',
            ]);
        }

        $atribut = [
            'id_dokumen' => $dokumen->getKey(),
            'id_timeline' => $timeline->getKey(),
        ];

        try {
            return BuktiHistory::firstOrCreate($atribut);
        } catch (UniqueConstraintViolationException) {
            return BuktiHistory::query()->where($atribut)->firstOrFail();
        }
    }
}
