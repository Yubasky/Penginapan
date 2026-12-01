<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddUlasanJsonToKuliner extends Migration
{
    public function up()
    {
        $fields = [];
        if (! $this->db->fieldExists('ulasan_json', 'kuliner')) {
            $fields['ulasan_json'] = [
                'type' => 'TEXT',
                'null' => true,
            ];
        }
        if (! $this->db->fieldExists('ulasan_synced_at', 'kuliner')) {
            $fields['ulasan_synced_at'] = [
                'type' => 'TIMESTAMP',
                'null' => true,
            ];
        }
        if ($fields !== []) {
            $this->forge->addColumn('kuliner', $fields);
        }
    }

    public function down()
    {
        foreach (['ulasan_json', 'ulasan_synced_at'] as $col) {
            if ($this->db->fieldExists($col, 'kuliner')) {
                $this->forge->dropColumn('kuliner', $col);
            }
        }
    }
}
