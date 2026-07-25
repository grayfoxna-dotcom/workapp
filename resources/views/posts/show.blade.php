{{-- Trang hiển thị chi tiết bài viết (Guest) --}}
@extends('layouts.app')

@section('content')
    <div class="post-content-wrapper">
        @if(isset($post) && $post->blocks->count() > 0)
            @foreach ($post->blocks as $block)
                {{-- Mỗi block được bọc trong 1 section --}}
                <section id="block-{{ $block->id }}" class="block-section block-{{ $block->type }}">
                    {{-- Render giao diện block tương ứng dựa vào type --}}
                    @includeIf('posts.partials.blocks.' . $block->type, [
                        'block' => $block,
                        'content' => $block->content
                    ])
                </section>
            @endforeach
        @else
            <p>Bài viết chưa có nội dung.</p>
        @endif
    </div>
@endsection
