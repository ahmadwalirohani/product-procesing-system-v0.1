<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <link rel="icon" href="{{ asset('favicon.ico') }}" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>تولیدي فابریکو مدیریتي سیسټم</title>
        <meta name="author" content="Ahmad wali rohani, Kamilsoft" />
        <meta name="keyword" content="Dry Fuits Managment, Product Tracking, Product Processing" />
        <link rel="manifest" href="/manifest.json">
  <!-- Fonts -->
  <link rel="preconnect" href="https://fonts.bunny.net">
  <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
  <link rel="stylesheet" type="text/css" href="{{ asset('loader.css') }}" />
  @vite(['resources/js/main.js'])
</head>
<style>
  html,body{
      font-family: Figtree, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans", sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol", "Noto Color Emoji" !important;
  }
  body{
  user-select: none
}
/* width */
::-webkit-scrollbar {
width: 4px;
}

/* button */
::-webkit-scrollbar-button {
background: var(--main-temp-bg);
}

/* Handle */
::-webkit-scrollbar-thumb {
background: rgba(196, 196, 196, 0.925);
}

/* Handle on hover */
::-webkit-scrollbar-thumb:hover {
background: #333333;
}

/* Track */
::-webkit-scrollbar-track {
background: transparent;
}

/* The track NOT covered by the handle.
::-webkit-scrollbar-track-piece {
background: #000;
}

/* Corner */
::-webkit-scrollbar-corner {
background: gray;
}

/* Resizer */
::-webkit-resizer {
background: gray;
}
</style>
<body>
  <div id="app">
    <div id="loading-bg">
      <div class="loading-logo">
        
      </div>
      <div class=" loading">
        <div class="effect-1 effects"></div>
        <div class="effect-2 effects"></div>
        <div class="effect-3 effects"></div>
      </div>
    </div>
  </div>
  
  <script>
    const loaderColor = localStorage.getItem('vuexy-initial-loader-bg') || '#FFFFFF'
    const primaryColor = localStorage.getItem('vuexy-initial-loader-color') || '#7367F0'
    localStorage.setItem("_SYSTEM_INFOS",JSON.stringify(@json($system_info)));
    if (loaderColor)
      document.documentElement.style.setProperty('--initial-loader-bg', loaderColor)

    if (primaryColor)
      document.documentElement.style.setProperty('--initial-loader-color', primaryColor)
      if ('serviceWorker' in navigator) {
             window.navigator.serviceWorker.register('{{asset("/services_worker.js")}}')
               .then(reg=>{
                    console.log("Service Registerd");
               })
               .catch(error=>{
                    console.error(error);
               });
          }
  </script>
  <style>
    html,body,th,td,h1,h2,h3,h4,h5,h6,li,span,div{
      font-family: Figtree, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans", sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol", "Noto Color Emoji" !important;
  }
  </style>
</body>

</html>
