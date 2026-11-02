<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Builders\ChatMessageBuilder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

final class ChatMessageCollection extends ResourceCollection
{
    /** @var class-string<ChatMessageResource> */
    public $collects = ChatMessageResource::class;

    /** @return array{data: array<int, mixed>, hasMore: bool} */
    public function toArray(Request $request): array
    {
        return [
            'data' => $this->collection->take(ChatMessageBuilder::PAGE_SIZE)->values()->all(),
            'hasMore' => $this->collection->count() > ChatMessageBuilder::PAGE_SIZE,
        ];
    }
}
