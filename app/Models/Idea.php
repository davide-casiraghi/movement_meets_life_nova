<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** An idea to develop ("Idee da sviluppare", dashboard of the website backend). */
class Idea extends Model
{
    protected $fillable = ['title', 'body', 'user_id'];

    /** The text as HTML: written in the editor, or plain text of before (lines kept). */
    public function bodyHtml(): string
    {
        $body = (string) $this->body;

        return $body === '' || preg_match('/<\/?(p|br|h[1-4]|strong|b|em|i|u|s|span|div|ul|ol|li|blockquote|table|a|hr)\b[^>]*>/i', $body) ? $body : nl2br(e($body), false);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
