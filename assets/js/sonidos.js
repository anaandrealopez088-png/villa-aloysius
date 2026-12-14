// assets/js/sonidos.js - Sistema de Audio con diagnóstico

class SonidosVilla {
    constructor() {
        this.audioFondo = null;
        this.ctx = null;
        this.muteado = localStorage.getItem('villa_sonido_muteado') === 'true';
        this.yaIniciado = localStorage.getItem('villa_sonido_iniciado') === 'true';
        this.volumenFondo = 0.3; // Volumen más alto para probar (30%)
        this.volumenEfectos = 0.2;
        this.errorCarga = false;
        
        this.inicializar();
    }

    inicializar() {
        // Crear el audio de fondo
        this.audioFondo = new Audio('../assets/sounds/fondo.mp3');
        this.audioFondo.loop = true;
        this.audioFondo.volume = this.volumenFondo;
        
        // Detectar errores de carga
        this.audioFondo.addEventListener('error', (e) => {
            console.error('❌ Error al cargar fondo.mp3:', e);
            this.errorCarga = true;
            alert('⚠️ No se pudo cargar el archivo de audio.\n\nVerifica que exista:\n/assets/sounds/fondo.mp3');
        });
        
        // Detectar cuando puede reproducirse
        this.audioFondo.addEventListener('canplaythrough', () => {
            console.log('✅ fondo.mp3 cargado correctamente');
        });
        
        // Si ya fue iniciado antes, reproducir automáticamente
        if (this.yaIniciado && !this.muteado) {
            this.audioFondo.play().then(() => {
                console.log('🎵 Música de fondo reproduciéndose');
            }).catch(err => {
                console.log('⚠️ No se pudo reproducir automáticamente:', err);
            });
        }
        
        // Crear contexto de audio para efectos
        document.addEventListener('click', () => {
            if (!this.ctx) {
                this.ctx = new (window.AudioContext || window.webkitAudioContext)();
            }
        }, { once: true });
        
        this.crearControlFlotante();
        console.log('🎵 Sistema de sonidos cargado');
    }

    iniciarFondo() {
        if (this.muteado) return;
        
        if (this.errorCarga) {
            alert('❌ El archivo fondo.mp3 no se pudo cargar. Revisa la carpeta /assets/sounds/');
            return;
        }
        
        this.audioFondo.play().then(() => {
            this.yaIniciado = true;
            localStorage.setItem('villa_sonido_iniciado', 'true');
            this.actualizarIconoControl();
            console.log('🎵 Música iniciada correctamente');
        }).catch(err => {
            console.error('❌ Error al reproducir:', err);
            alert('⚠️ Error al reproducir el audio:\n' + err.message);
        });
    }

    pausarFondo() {
        this.audioFondo.pause();
        this.actualizarIconoControl();
    }

    toggleFondo() {
        if (this.audioFondo.paused) {
            this.iniciarFondo();
        } else {
            this.pausarFondo();
        }
    }

    mutear() {
        this.muteado = !this.muteado;
        localStorage.setItem('villa_sonido_muteado', this.muteado);
        
        if (this.muteado) {
            this.audioFondo.pause();
        } else {
            this.iniciarFondo();
        }
        this.actualizarIconoControl();
    }

    cambiarVolumenFondo(valor) {
        this.volumenFondo = valor;
        this.audioFondo.volume = valor;
    }

    // ============================================
    // EFECTOS DE SONIDO
    // ============================================
    
    reproducirClic() {
        if (this.muteado || !this.ctx) return;
        const t = this.ctx.currentTime;
        const osc = this.ctx.createOscillator();
        const gain = this.ctx.createGain();
        
        osc.type = 'sine';
        osc.frequency.setValueAtTime(800, t);
        osc.frequency.exponentialRampToValueAtTime(600, t + 0.1);
        
        gain.gain.setValueAtTime(0, t);
        gain.gain.linearRampToValueAtTime(this.volumenEfectos * 0.3, t + 0.01);
        gain.gain.exponentialRampToValueAtTime(0.001, t + 0.15);
        
        osc.connect(gain);
        gain.connect(this.ctx.destination);
        osc.start(t);
        osc.stop(t + 0.15);
    }

    reproducirAprobar() {
        if (this.muteado || !this.ctx) return;
        const t = this.ctx.currentTime;
        this.tocarNotaSuave(523.25, t, 0.4);
        this.tocarNotaSuave(659.25, t + 0.15, 0.4);
        this.tocarNotaSuave(783.99, t + 0.3, 0.6);
    }

    reproducirRechazo() {
        if (this.muteado || !this.ctx) return;
        const t = this.ctx.currentTime;
        const osc = this.ctx.createOscillator();
        const gain = this.ctx.createGain();
        
        osc.type = 'sine';
        osc.frequency.setValueAtTime(220, t);
        osc.frequency.exponentialRampToValueAtTime(165, t + 0.5);
        
        gain.gain.setValueAtTime(0, t);
        gain.gain.linearRampToValueAtTime(this.volumenEfectos * 0.25, t + 0.02);
        gain.gain.exponentialRampToValueAtTime(0.001, t + 0.6);
        
        osc.connect(gain);
        gain.connect(this.ctx.destination);
        osc.start(t);
        osc.stop(t + 0.6);
    }

    reproducirNotificacion() {
        if (this.muteado || !this.ctx) return;
        const t = this.ctx.currentTime;
        this.tocarCampana(440, t, 1.5, 0.3);
        this.tocarCampana(880, t, 1.2, 0.15);
        this.tocarCampana(1320, t, 1.0, 0.08);
    }

    tocarNotaSuave(frecuencia, inicio, duracion) {
        const osc = this.ctx.createOscillator();
        const gain = this.ctx.createGain();
        
        osc.type = 'sine';
        osc.frequency.value = frecuencia;
        
        const vol = this.volumenEfectos * 0.25;
        gain.gain.setValueAtTime(0, inicio);
        gain.gain.linearRampToValueAtTime(vol, inicio + 0.02);
        gain.gain.exponentialRampToValueAtTime(0.001, inicio + duracion);
        
        osc.connect(gain);
        gain.connect(this.ctx.destination);
        osc.start(inicio);
        osc.stop(inicio + duracion + 0.1);
    }

    tocarCampana(frecuencia, inicio, duracion, volumen) {
        const osc = this.ctx.createOscillator();
        const gain = this.ctx.createGain();
        
        osc.type = 'sine';
        osc.frequency.value = frecuencia;
        
        const vol = this.volumenEfectos * volumen;
        gain.gain.setValueAtTime(0, inicio);
        gain.gain.linearRampToValueAtTime(vol, inicio + 0.01);
        gain.gain.exponentialRampToValueAtTime(0.001, inicio + duracion);
        
        osc.connect(gain);
        gain.connect(this.ctx.destination);
        osc.start(inicio);
        osc.stop(inicio + duracion + 0.1);
    }

    reproducirEfecto(nombre) {
        switch (nombre) {
            case 'clic': this.reproducirClic(); break;
            case 'aprobar': this.reproducirAprobar(); break;
            case 'rechazo': this.reproducirRechazo(); break;
            case 'notificacion': this.reproducirNotificacion(); break;
        }
    }

    // ============================================
    // CONTROL FLOTANTE MEJORADO
    // ============================================
    crearControlFlotante() {
        const control = document.createElement('div');
        control.id = 'controlSonidos';
        control.innerHTML = `
            <button id="btnToggleSonido" title="Control de sonido">🔇</button>
            <div id="panelSonido" class="oculto">
                <div class="control-fila">
                    <label>🎵 Fondo:</label>
                    <input type="range" id="sliderFondo" min="0" max="0.5" step="0.01" value="${this.volumenFondo}">
                </div>
                <div class="control-fila">
                    <label>🔔 Efectos:</label>
                    <input type="range" id="sliderEfectos" min="0" max="0.4" step="0.01" value="${this.volumenEfectos}">
                </div>
                <button id="btnProbarFondo" style="margin-top:0.5rem; width:100%; padding:0.5rem; background:#48bb78; color:white; border:none; border-radius:6px; cursor:pointer; font-weight:bold;">▶️ Probar Fondo</button>
            </div>
        `;
        document.body.appendChild(control);

        const estilo = document.createElement('style');
        estilo.textContent = `
            #controlSonidos { position: fixed; bottom: 20px; right: 20px; z-index: 9999; font-family: 'Segoe UI', sans-serif; }
            #btnToggleSonido { width: 55px; height: 55px; border-radius: 50%; border: none; background: linear-gradient(135deg, #5a67d8, #9f7aea); color: white; font-size: 1.5rem; cursor: pointer; box-shadow: 0 4px 15px rgba(90, 103, 216, 0.4); transition: all 0.3s; display: flex; align-items: center; justify-content: center; }
            #btnToggleSonido:hover { transform: scale(1.1); box-shadow: 0 6px 20px rgba(90, 103, 216, 0.6); }
            #panelSonido { position: absolute; bottom: 65px; right: 0; background: white; padding: 1rem; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.15); width: 220px; }
            #panelSonido.oculto { display: none; }
            .control-fila { display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.8rem; font-size: 0.85rem; color: #4a5568; }
            .control-fila:last-of-type { margin-bottom: 0.5rem; }
            .control-fila input[type="range"] { width: 110px; accent-color: #5a67d8; }
        `;
        document.head.appendChild(estilo);

        document.getElementById('btnToggleSonido').addEventListener('click', () => {
            document.getElementById('panelSonido').classList.toggle('oculto');
            this.reproducirClic();
        });

        // Botón para probar el fondo manualmente
        document.getElementById('btnProbarFondo').addEventListener('click', () => {
            this.iniciarFondo();
        });

        document.getElementById('sliderFondo').addEventListener('input', (e) => {
            this.cambiarVolumenFondo(parseFloat(e.target.value));
        });

        document.getElementById('sliderEfectos').addEventListener('input', (e) => {
            this.volumenEfectos = parseFloat(e.target.value);
        });

        this.actualizarIconoControl();
    }

    actualizarIconoControl() {
        const btn = document.getElementById('btnToggleSonido');
        if (!btn) return;
        if (this.muteado) btn.textContent = '🔇';
        else if (this.audioFondo && !this.audioFondo.paused) btn.textContent = '🔊';
        else btn.textContent = '🔈';
    }
}

const villaSonidos = new SonidosVilla();

document.addEventListener('DOMContentLoaded', () => {
    const interactivos = document.querySelectorAll(
        'button, a, .btn-accion, .btn-primary, .btn-secondary, .btn-next, .btn-submit, .selection-card, .espacio-card, .menu-card, .tab-btn'
    );
    
    interactivos.forEach(el => {
        el.addEventListener('click', () => {
            if (el.classList.contains('btn-aprobar')) {
                villaSonidos.reproducirEfecto('aprobar');
            } else if (el.classList.contains('btn-rechazar') || el.classList.contains('btn-cancelar') || el.classList.contains('btn-eliminar')) {
                villaSonidos.reproducirEfecto('rechazo');
            } else if (el.classList.contains('btn-ver')) {
                villaSonidos.reproducirEfecto('notificacion');
            } else {
                villaSonidos.reproducirEfecto('clic');
            }
        });
    });
});