<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'ADI-digital')</title>
    <link rel="icon" type="image/png" href="{{ asset('logo-small.png?v=2') }}">

    {{-- Many visitors have a slow connection: only Bootstrap may delay the page,
         the fonts and icons appear when they are ready. --}}
    <link rel="preconnect" href="https://cdn.jsdelivr.net">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    @php($late = [
        'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css',
        'https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Montserrat:wght@700;800&display=swap',
    ])
    @foreach($late as $url)
        <link rel="stylesheet" href="{{ $url }}" media="print" onload="this.media='all'">
        <noscript><link rel="stylesheet" href="{{ $url }}"></noscript>
    @endforeach

    <style>
        :root {
            --primary-color: #146c43;
            --primary-light: #198754;
            --primary-dark: #0d5030;
            --primary-gradient: linear-gradient(135deg, #146c43 0%, #0d5030 100%);
            --accent-color: #ffc107;
            --accent-light: #ffdb70;
            --light-color: #f8f9fa;
            --dark-color: #343a40;
            --shadow-sm: 0 2px 4px rgba(0, 0, 0, 0.05);
            --shadow-md: 0 4px 6px rgba(0, 0, 0, 0.07);
            --shadow-lg: 0 10px 25px rgba(0, 0, 0, 0.1);
            --shadow-xl: 0 20px 40px rgba(0, 0, 0, 0.15);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            color: #333;
            line-height: 1.7;
            overflow-x: hidden;
            background: #ffffff;
        }

        h1,
        h2,
        h3,
        h4,
        h5,
        h6 {
            font-family: 'Montserrat', sans-serif;
            font-weight: 700;
            line-height: 1.3;
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 10px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f1f1;
        }

        ::-webkit-scrollbar-thumb {
            background: var(--primary-color);
            border-radius: 5px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--primary-dark);
        }

        /* Custom Selection */
        ::selection {
            background: rgba(20, 108, 67, 0.2);
            color: var(--primary-dark);
        }
    </style>

    @stack('styles')
</head>

<body>
    @yield('content')

    @stack('scripts')
</body>

</html>
