<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>@page { margin: 10mm 10mm; } body { margin: 0; }</style>
    @include('reports._styles')
</head>
<body>
    @foreach ($cards as $card)
        <div @class(['rc-page' => ! $loop->last])>
            @include('reports._card', ['card' => $card])
        </div>
    @endforeach
</body>
</html>
