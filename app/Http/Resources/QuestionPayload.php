<?php

namespace App\Http\Resources;

use App\Models\Question;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Payload soal untuk klien ujian. WHITELIST eksplisit:
 * kunci jawaban dan pembahasan tidak boleh bocor (design §6).
 *
 * @mixin \App\Models\Question
 */
class QuestionPayload extends JsonResource
{
    /** Bentuk payload untuk satu soal (dipakai langsung tanpa wrap "data"). */
    public static function for(Question $q): array
    {
        return [
            'id' => $q->id,
            'type' => $q->type,
            'materi' => $q->materi,
            'indikator' => $q->indikator,
            'tingkat' => $q->tingkat,
            'stem' => $q->stem,
            'options' => $q->options,
            'media_url' => $q->media_path ? url('storage/'.$q->media_path) : null,
            'sort' => $q->id,
        ];
    }

    public function toArray(Request $request): array
    {
        return self::for($this->resource);
    }
}
