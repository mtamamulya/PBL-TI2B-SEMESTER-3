<?php

namespace App\BackendKel2\Workflow;

/**
 * Alur pengajuan berita. Status disimpan di kolom berita.status (ColumnStore).
 *
 *   draft -> diajukan -> publish
 *               |-> revisi/direvisi -> diajukan
 *               |-> ditolak (status akhir)
 *
 * Kode 'publish' mengikuti ERD, labelnya tetap "Dipublikasikan" seperti di UI.
 * Kode 'revisi' mengikuti BeritaController & migrasi BE-7. 'direvisi' tetap dikenali
 * sebagai alias lama agar data lama dan modul lain yang memakai nama tersebut kompatibel.
 * "Ajukan Berita" boleh langsung memulai alur di status diajukan.
 */
final class BeritaWorkflow
{
    public const KEY = 'berita';

    public static function definition(): WorkflowDefinition
    {
        return new WorkflowDefinition(
            key: self::KEY,
            labels: [
                'draft' => 'Draft',
                'diajukan' => 'Diajukan',
                'revisi' => 'Direvisi',
                'direvisi' => 'Direvisi',
                'publish' => 'Dipublikasikan',
                'ditolak' => 'Ditolak',
            ],
            startable: ['draft', 'diajukan'],
            transitions: [
                ['from' => 'draft', 'to' => 'diajukan', 'by' => [Actor::OWNER]],
                ['from' => 'diajukan', 'to' => 'publish', 'by' => [Actor::STAFF]],
                ['from' => 'diajukan', 'to' => 'revisi', 'by' => [Actor::STAFF], 'note' => true],
                ['from' => 'diajukan', 'to' => 'direvisi', 'by' => [Actor::STAFF], 'note' => true],
                ['from' => 'diajukan', 'to' => 'ditolak', 'by' => [Actor::STAFF], 'note' => true],
                ['from' => 'revisi', 'to' => 'diajukan', 'by' => [Actor::OWNER]],
                ['from' => 'direvisi', 'to' => 'diajukan', 'by' => [Actor::OWNER]],
            ],
            // Sesuai Blade & BeritaController: tombol edit hanya untuk Draft dan kedua kode Revisi.
            editable: ['draft', 'revisi', 'direvisi'],
            deletable: ['draft'],
        );
    }
}
