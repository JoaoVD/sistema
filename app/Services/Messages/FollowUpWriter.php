<?php

namespace App\Services\Messages;

interface FollowUpWriter
{
    /**
     * @param  array{niche:string, business_name:string, sender_name:string, first_message:string}  $context
     */
    public function write(array $context): string;
}
