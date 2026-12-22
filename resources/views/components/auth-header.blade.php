@props([
    'title',
    'description',
])

<div class="flex w-full flex-col gap-2 text-left">
    <h1 class="text-2xl font-bold tracking-tight text-white">{{ $title }}</h1>
    <p class="text-sm leading-6 text-zinc-400">{{ $description }}</p>
</div>