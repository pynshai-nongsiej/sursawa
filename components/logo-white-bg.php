<div class="logo-container">
    <div class="title-area">
        <div class="title-line"></div>
        <div class="title">SURSAWA</div>
        <div class="title-line"></div>
    </div>
    <div class="music-elements">
        <div class="vinyl">
            <div class="vinyl-center"></div>
        </div>
        <div class="headphones">
            <div class="headphone-band"></div>
            <div class="headphone-cup left"></div>
            <div class="headphone-cup right"></div>
        </div>
        <div class="cassette"></div>
    </div>
</div>

<style>
.logo-container {
    background: transparent;
    width: 400px;
    height: 400px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    position: relative;
    overflow: hidden;
}

.title-area {
    display: flex;
    flex-direction: column;
    align-items: center;
    margin-bottom: 30px;
    width: 100%;
}

.title-line {
    height: 2px;
    width: 80%;
    background-color: #5eb3c4;
    margin: 10px 0;
    box-shadow: 0 0 10px rgba(94, 179, 196, 0.7);
    animation: lineGlow 2s ease-in-out infinite alternate;
}

@keyframes lineGlow {
    0% { box-shadow: 0 0 5px rgba(94, 179, 196, 0.5); }
    100% { box-shadow: 0 0 15px rgba(94, 179, 196, 0.9); }
}

.title {
    color: #5eb3c4;
    font-size: 60px;
    font-weight: 300;
    letter-spacing: 6px;
    text-align: center;
    font-family: Arial, sans-serif;
    text-shadow: 0 0 15px rgba(94, 179, 196, 0.6);
    animation: titleGlow 3s ease-in-out infinite;
}

@keyframes titleGlow {
    0%, 100% { text-shadow: 0 0 10px rgba(94, 179, 196, 0.4); }
    50% { text-shadow: 0 0 20px rgba(94, 179, 196, 0.8); }
}

.music-elements {
    position: relative;
    width: 250px;
    height: 250px;
}

.vinyl {
    width: 200px;
    height: 200px;
    background: #000000;
    border-radius: 50%;
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    z-index: 1;
    box-shadow: 0 0 15px rgba(0,0,0,0.5);
    animation: vinylSpin 20s linear infinite, vinylGlow 4s ease-in-out infinite alternate;
}

@keyframes vinylGlow {
    0% { box-shadow: 0 0 10px rgba(0,0,0,0.4); }
    100% { box-shadow: 0 0 20px rgba(0,0,0,0.7); }
}

@keyframes vinylSpin {
    0% { transform: translate(-50%, -50%) rotate(0deg); }
    100% { transform: translate(-50%, -50%) rotate(360deg); }
}

.vinyl-center {
    position: absolute;
    width: 60px;
    height: 60px;
    background: #f4d03f;
    border-radius: 50%;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    box-shadow: 0 0 15px rgba(244,208,63,0.5);
    animation: centerGlow 3s ease-in-out infinite alternate;
}

@keyframes centerGlow {
    0% { box-shadow: 0 0 10px rgba(244,208,63,0.4); }
    100% { box-shadow: 0 0 20px rgba(244,208,63,0.8); }
}

.headphones {
    position: absolute;
    top: -20px;
    left: 40px;
    width: 120px;
    height: 80px;
    z-index: 2;
}

.headphone-band {
    width: 120px;
    height: 60px;
    border: 8px solid #5eb3c4;
    border-bottom: none;
    border-radius: 60px 60px 0 0;
    position: absolute;
    top: 0;
    left: 0;
    background: transparent;
    box-shadow: 0 0 10px rgba(94, 179, 196, 0.5);
    animation: headphoneGlow 3s ease-in-out infinite alternate;
}

@keyframes headphoneGlow {
    0% { box-shadow: 0 0 5px rgba(94, 179, 196, 0.3); }
    100% { box-shadow: 0 0 15px rgba(94, 179, 196, 0.7); }
}

.headphone-cup {
    position: absolute;
    width: 25px;
    height: 40px;
    background: #5eb3c4;
    border-radius: 8px;
    top: 50px;
    box-shadow: 0 0 8px rgba(94, 179, 196, 0.5);
    animation: cupGlow 2.5s ease-in-out infinite alternate;
}

@keyframes cupGlow {
    0% { box-shadow: 0 0 5px rgba(94, 179, 196, 0.3); }
    100% { box-shadow: 0 0 12px rgba(94, 179, 196, 0.7); }
}

.headphone-cup.left {
    left: 0;
}

.headphone-cup.right {
    right: 0;
}

.cassette {
    position: absolute;
    bottom: 20px;
    right: 0;
    width: 70px;
    height: 45px;
    background: #f4d03f;
    border-radius: 3px;
    z-index: 2;
    box-shadow: 0 0 12px rgba(244,208,63,0.5);
    animation: cassetteGlow 3s ease-in-out infinite alternate;
}

@keyframes cassetteGlow {
    0% { box-shadow: 0 0 8px rgba(244,208,63,0.4); }
    100% { box-shadow: 0 0 18px rgba(244,208,63,0.8); }
}

.cassette::before {
    content: '';
    position: absolute;
    top: 12px;
    left: 8px;
    width: 54px;
    height: 4px;
    background: #666;
}

.cassette::after {
    content: '';
    position: absolute;
    top: 25px;
    left: 15px;
    width: 10px;
    height: 10px;
    background: transparent;
    border: 2px solid #333;
    border-radius: 50%;
    box-shadow: 30px 0 0 -2px #333;
}
</style>
