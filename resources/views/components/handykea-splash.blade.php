{{-- HandyKea Splash Screen Component --}}
<div class="handykea-splash-screen" style="
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: linear-gradient(135deg, #4A7C59 0%, #5A8C69 100%);
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    z-index: 9999;
    transition: opacity 0.5s ease-out;
">
    <div class="splash-content" style="text-align: center; color: white;">
        <img src="{{asset('images/handykea-logo-dark.svg')}}" 
             alt="HandyKea" 
             class="splash-logo"
             style="max-width: 250px; margin-bottom: 20px;">
        
        <div class="loading-spinner" style="
            width: 40px;
            height: 40px;
            border: 3px solid rgba(255,255,255,0.3);
            border-top: 3px solid white;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 0 auto;
        "></div>
        
        <p style="margin-top: 20px; font-size: 16px; opacity: 0.9;">
            Loading your home services...
        </p>
    </div>
</div>

<style>
@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.handykea-splash-screen.fade-out {
    opacity: 0;
    pointer-events: none;
}
</style>

<script>
// Auto-hide splash screen after 2 seconds or when page is loaded
document.addEventListener('DOMContentLoaded', function() {
    setTimeout(function() {
        const splash = document.querySelector('.handykea-splash-screen');
        if (splash) {
            splash.classList.add('fade-out');
            setTimeout(function() {
                splash.style.display = 'none';
            }, 500);
        }
    }, 2000);
});
</script>