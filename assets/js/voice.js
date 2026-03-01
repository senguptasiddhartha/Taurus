// ============================================================
// Taurus – assets/js/voice.js
// Web Speech API TTS (Hindi / English)
// ============================================================

const Voice = (() => {
    let enabled = true;
    let lang = localStorage.getItem('taurus_voice_lang') || 'hi-IN';

    function setLang(l) {
        lang = l;
        localStorage.setItem('taurus_voice_lang', l);
    }

    function setEnabled(v) { enabled = v; }

    function speak(text, onEnd = null) {
        if (!enabled || !window.speechSynthesis) return;
        window.speechSynthesis.cancel();
        const utter = new SpeechSynthesisUtterance(text);
        utter.lang = lang;
        utter.rate = 0.9;
        utter.pitch = 1.0;
        if (onEnd) utter.onend = onEnd;

        // Slight delay to ensure cancel registers
        setTimeout(() => window.speechSynthesis.speak(utter), 100);
    }

    function speakBreed(breed, confidence) {
        const conf = Math.round(confidence);
        let text;
        if (lang === 'hi-IN') {
            const hindiMap = {
                'Gir': 'Gir', 'Sahiwal': 'Sahiwal',
                'Murrah': 'Murrah', 'Crossbreed': 'Sankara'
            };
            const h = hindiMap[breed] || breed;
            text = `Yeh ${h} nasl ki gaay hai. Vishwas star ${conf} pratishat hai.`;
        } else {
            text = `This animal has been identified as a ${breed} breed with ${conf} percent confidence.`;
        }
        speak(text);
        return text;
    }

    function speakRegistered(regId) {
        if (lang === 'hi-IN') {
            speak(`Pashu safaltapurvak register ho gaya hai. Registration ID hai ${regId.split('').join(' ')}.`);
        } else {
            speak(`Animal successfully registered. Your registration ID is ${regId}.`);
        }
    }

    function speakDuplicate() {
        if (lang === 'hi-IN') {
            speak('Savdhan! Yeh pashu pehle se registered lag raha hai. Duplicate check kijiye.');
        } else {
            speak('Warning! This animal may already be registered. Please verify for duplicates.');
        }
    }

    return { speak, speakBreed, speakRegistered, speakDuplicate, setLang, setEnabled, getLang: () => lang };
})();
