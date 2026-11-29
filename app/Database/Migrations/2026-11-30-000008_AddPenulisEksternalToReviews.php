<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPenulisEksternalToReviews extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('penulis_eksternal', 'reviews')) {
            $this->forge->addColumn('reviews', [
                'penulis_eksternal' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'null'       => true,
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('penulis_eksternal', 'reviews')) {
            $this->forge->dropColumn('reviews', 'penulis_eksternal');
        }
    }
}

