<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChairMessage extends Model
{
    protected $fillable = ['quote', 'name', 'title', 'visible'];

    protected function casts(): array
    {
        return ['visible' => 'boolean'];
    }

    /** Inisial avatar: huruf pertama dua kata pertama nama. */
    public function initials(): string
    {
        $words = preg_split('/\s+/', trim((string) $this->name), -1, PREG_SPLIT_NO_EMPTY);
        $out = '';
        foreach (array_slice($words, 0, 2) as $w) {
            $out .= mb_strtoupper(mb_substr($w, 0, 1));
        }

        return $out !== '' ? $out : '?';
    }
}
