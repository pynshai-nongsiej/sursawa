<div class="logo-container-navbar">
    <div class="title-area-navbar">
        <div class="title-line-navbar"></div>
        <div class="title-navbar">SURSAWA</div>
        <div class="title-line-navbar"></div>
    </div>
    <div class="music-elements-navbar">
        <div class="vinyl-navbar">
            <div class="vinyl-center-navbar"></div>
        </div>
        <div class="headphones-navbar">
            <div class="headphone-band-navbar"></div>
            <div class="headphone-cup-navbar left"></div>
            <div class="headphone-cup-navbar right"></div>
        </div>
        <div class="cassette-navbar"></div>
    </div>
</div>

<style>
.logo-container-navbar {
    background: transparent;
    width: 120px;
    height: 40px;
    display: flex;
    flex-direction: row;
    align-items: center;
    justify-content: flex-start;
    position: relative;
    overflow: visible;
}

.title-area-navbar {
    display: flex;
    flex-direction: column;
    align-items: center;
    width: 70px;
    margin-right: 5px;
    z-index: 2;
}

.title-line-navbar {
    height: 1px;
    width: 100%;
    background-color: #5eb3c4;
    margin: 2px 0;
    box-shadow: 0 0 5px rgba(94, 179, 196, 0.7);
    animation: lineGlowNavbar 2s ease-in-out infinite alternate;
}

@keyframes lineGlowNavbar {
    0% { box-shadow: 0 0 2px rgba(94, 179, 196, 0.5); }
    100% { box-shadow: 0 0 5px rgba(94, 179, 196, 0.9); }
}

.title-navbar {
    color: #5eb3c4;
    font-size: 16px;
    font-weight: 300;
    letter-spacing: 1px;
    text-align: center;
    font-family: Arial, sans-serif;
    text-shadow: 0 0 5px rgba(94, 179, 196, 0.6);
    animation: titleGlowNavbar 3s ease-in-out infinite;
}

@keyframes titleGlowNavbar {
    0%, 100% { text-shadow: 0 0 3px rgba(94, 179, 196, 0.4); }
    50% { text-shadow: 0 0 6px rgba(94, 179, 196, 0.8); }
}

.music-elements-navbar {
    position: relative;
    width: 40px;
    height: 40px;
}

.vinyl-navbar {
    width: 30px;
    height: 30px;
    background: #000000;
    border-radius: 50%;
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    z-index: 1;
    box-shadow: 0 0 5px rgba(0,0,0,0.5);
    animation: vinylSpinNavbar 20s linear infinite, vinylGlowNavbar 4s ease-in-out infinite alternate;
}

@keyframes vinylGlowNavbar {
    0% { box-shadow: 0 0 3px rgba(0,0,0,0.4); }
    100% { box-shadow: 0 0 6px rgba(0,0,0,0.7); }
}

@keyframes vinylSpinNavbar {
    0% { transform: translate(-50%, -50%) rotate(0deg); }
    100% { transform: translate(-50%, -50%) rotate(360deg); }
}

.vinyl-center-navbar {
    position: absolute;
    width: 10px;
    height: 10px;
    background: #f4d03f;
    border-radius: 50%;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    box-shadow: 0 0 5px rgba(244,208,63,0.5);
    animation: centerGlowNavbar 3s ease-in-out infinite alternate;
}

@keyframes centerGlowNavbar {
    0% { box-shadow: 0 0 3px rgba(244,208,63,0.4); }
    100% { box-shadow: 0 0 6px rgba(244,208,63,0.8); }
}

.headphones-navbar {
    position: absolute;
    top: -5px;
    left: 5px;
    width: 20px;
    height: 15px;
    z-index: 2;
}

.headphone-band-navbar {
    width: 20px;
    height: 10px;
    border: 2px solid #5eb3c4;
    border-bottom: none;
    border-radius: 10px 10px 0 0;
    position: absolute;
    top: 0;
    left: 0;
    background: transparent;
    box-shadow: 0 0 3px rgba(94, 179, 196, 0.5);
    animation: headphoneGlowNavbar 3s ease-in-out infinite alternate;
}

@keyframes headphoneGlowNavbar {
    0% { box-shadow: 0 0 2px rgba(94, 179, 196, 0.3); }
    100% { box-shadow: 0 0 4px rgba(94, 179, 196, 0.7); }
}

.headphone-cup-navbar {
    position: absolute;
    width: 5px;
    height: 8px;
    background: #5eb3c4;
    border-radius: 2px;
    top: 8px;
    box-shadow: 0 0 3px rgba(94, 179, 196, 0.5);
    animation: cupGlowNavbar 2.5s ease-in-out infinite alternate;
}

@keyframes cupGlowNavbar {
    0% { box-shadow: 0 0 2px rgba(94, 179, 196, 0.3); }
    100% { box-shadow: 0 0 4px rgba(94, 179, 196, 0.7); }
}

.headphone-cup-navbar.left {
    left: 0;
}

.headphone-cup-navbar.right {
    right: 0;
}

.cassette-navbar {
    position: absolute;
    bottom: 5px;
    right: 0;
    width: 12px;
    height: 8px;
    background: #f4d03f;
    border-radius: 1px;
    z-index: 2;
    box-shadow: 0 0 3px rgba(244,208,63,0.5);
    animation: cassetteGlowNavbar 3s ease-in-out infinite alternate;
}

@keyframes cassetteGlowNavbar {
    0% { box-shadow: 0 0 2px rgba(244,208,63,0.4); }
    100% { box-shadow: 0 0 4px rgba(244,208,63,0.8); }
}

.cassette-navbar::before {
    content: '';
    position: absolute;
    top: 2px;
    left: 2px;
    width: 8px;
    height: 1px;
    background: #666;
}

.cassette-navbar::after {
    content: '';
    position: absolute;
    top: 4px;
    left: 3px;
    width: 2px;
    height: 2px;
    background: transparent;
    border: 1px solid #333;
    border-radius: 50%;
    box-shadow: 4px 0 0 -1px #333;
}
</style>
