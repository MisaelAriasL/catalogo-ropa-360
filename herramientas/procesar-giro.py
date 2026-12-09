"""
Video de Flow (un modelo girando con la prenda puesta) → giro 360° para el catálogo.
Lo usa el panel en segundo plano (App\\Jobs\\ProcesarGiro). Basado en video-a-giro.py.

    python herramientas/procesar-giro.py VIDEO CARPETA_SALIDA [--claves 0:2.2,90:3.0,180:4.1,270:6.0,360:6.9] [--frames 36]

Deja en CARPETA_SALIDA:
    001.webp … 036.webp   las fotos del giro (una cada 10°), sin fondo, alineadas, 800 × 1200
    frente.webp           el modelo de frente (0°)    → foto del modelo con la prenda
    espalda.webp          el modelo de espaldas (la foto del medio entre los dos perfiles)

--claves   en qué segundo del video está el modelo de frente (0), de perfil (90), de espaldas (180),
           del otro perfil (270) y otra vez de frente (360). Si no se dan, se CALCULAN SOLAS:
           se mide cuánto cambia la imagen en cada momento y la vuelta se reparte según ese
           movimiento (así no importa si el modelo se queda quieto al principio o de espaldas).

Revisiones (avisos que se muestran en el panel):
  - video chico (menos de 720 px de ancho)
  - no se ven los pies (entonces se alinea con la cabeza arriba y el corte abajo)
  - la vuelta parece incompleta: los dos perfiles (90° y 270°) deberían mirar a lados contrarios
  - no termina de frente como empezó

Salida para el panel (una por línea):
    PROGRESO <hechas> <total>
    RESULTADO {json con duracion, ancho, alto, claves, sin_pies, avisos}
Si falla: el motivo en la salida de errores y código 1.
"""
import json
import sys
from pathlib import Path

import cv2
import numpy as np
from PIL import Image

ANCHO, ALTO = 800, 1200
ARRIBA, ABAJO = 90, 1130          # igual que los modelos fijos
DURACION_MAXIMA = 30.5            # segundos
ANGULOS_CLAVE = [0, 90, 180, 270, 360]


class ErrorVideo(Exception):
    """Un problema del video que la tienda puede corregir (se muestra tal cual en el panel)."""


def progreso(hechas: int, total: int) -> None:
    print(f"PROGRESO {hechas} {total}", flush=True)


# ---------------------------------------------------------------- lectura

def abrir(video: Path):
    cap = cv2.VideoCapture(str(video))
    if not cap.isOpened():
        raise ErrorVideo("no se pudo abrir el video (¿está dañado o no es un video?)")
    fps = cap.get(cv2.CAP_PROP_FPS) or 30
    total = int(cap.get(cv2.CAP_PROP_FRAME_COUNT))
    ancho = int(cap.get(cv2.CAP_PROP_FRAME_WIDTH))
    alto = int(cap.get(cv2.CAP_PROP_FRAME_HEIGHT))
    if total < 10:
        raise ErrorVideo("el video es demasiado corto")
    return cap, fps, total, ancho, alto


def cuadro(cap, indice: int) -> np.ndarray:
    cap.set(cv2.CAP_PROP_POS_FRAMES, indice)
    ok, img = cap.read()
    if not ok:
        raise ErrorVideo(f"no se pudo leer el cuadro {indice} del video")
    return img


# ---------------------------------------------------------------- claves automáticas

def apariencia(img: np.ndarray) -> np.ndarray:
    """El modelo recortado (sin el fondo liso) en gris y en chico, para comparar cuadros."""
    chico = cv2.resize(img, (180, 320), interpolation=cv2.INTER_AREA).astype(np.int16)
    borde = np.concatenate([chico[:8].reshape(-1, 3), chico[:, :8].reshape(-1, 3), chico[:, -8:].reshape(-1, 3)])
    fondo = np.median(borde, axis=0)
    mascara = (np.abs(chico - fondo).sum(axis=2) > 45).astype(np.uint8)
    mascara = cv2.morphologyEx(mascara, cv2.MORPH_OPEN, np.ones((3, 3), np.uint8))
    gris = cv2.cvtColor(img, cv2.COLOR_BGR2GRAY)
    filas, cols = np.where(mascara.any(axis=1))[0], np.where(mascara.any(axis=0))[0]
    if len(filas) and len(cols):
        alto, ancho = gris.shape
        gris = gris[int(filas[0] * alto / 320):int(filas[-1] * alto / 320) + 1,
                    int(cols[0] * ancho / 180):int(cols[-1] * ancho / 180) + 1]
    return cv2.resize(gris, (32, 64), interpolation=cv2.INTER_AREA).astype(np.float32)


def tramo_mas_largo(fila: np.ndarray) -> int:
    """Largo del tramo continuo más largo de una fila de la máscara (el tronco, sin los brazos sueltos)."""
    x = np.where(fila)[0]
    if not len(x):
        return 0
    return max(len(t) for t in np.split(x, np.where(np.diff(x) > 1)[0] + 1))


def ancho_tronco(mascara: np.ndarray) -> float:
    """
    Ancho del tronco (a la altura del pecho) dividido por la altura del modelo.
    De frente y de espaldas es ANCHO; de perfil es ANGOSTO. Así se sabe en qué parte de la vuelta está.
    """
    filas = np.where(mascara.sum(axis=1) > 3)[0]
    if not len(filas):
        return 0.0
    arriba, alto = filas[0], max(1, filas[-1] - filas[0])
    pecho = mascara[int(arriba + 0.17 * alto):int(arriba + 0.30 * alto)]
    if not len(pecho):
        return 0.0
    return float(np.median([tramo_mas_largo(f) for f in pecho]) / alto)


def ancho_en_cuadro(img: np.ndarray) -> float:
    """ancho_tronco() con una máscara rápida (el fondo de Flow es liso), sin quitar el fondo con IA."""
    chico = cv2.resize(img, (270, 480), interpolation=cv2.INTER_AREA)
    lab = cv2.cvtColor(chico, cv2.COLOR_BGR2LAB).astype(np.int16)
    borde = np.concatenate([lab[:6].reshape(-1, 3), lab[:, :6].reshape(-1, 3), lab[:, -6:].reshape(-1, 3)])
    mascara = (np.abs(lab - np.median(borde, axis=0)).sum(axis=2) > 30).astype(np.uint8)
    mascara = cv2.morphologyEx(mascara, cv2.MORPH_OPEN, np.ones((3, 3), np.uint8))
    mascara = cv2.morphologyEx(mascara, cv2.MORPH_CLOSE, np.ones((5, 5), np.uint8))
    return ancho_tronco(mascara > 0)


def suavizar(valores: np.ndarray, ventana: int) -> np.ndarray:
    """Mediana móvil y después promedio: quita los saltos sueltos de un cuadro."""
    ventana = max(1, ventana | 1)
    mitad = ventana // 2
    relleno = np.pad(valores, mitad, mode="edge")
    mediana = np.array([np.median(relleno[i:i + ventana]) for i in range(len(valores))])
    return np.convolve(np.pad(mediana, mitad, mode="edge"), np.ones(ventana) / ventana, mode="valid")


def tramos_angostos(anchos: np.ndarray, desde: int, minimo: int) -> list[tuple[int, int]] | None:
    """
    Los tramos donde el modelo está de PERFIL (tronco angosto), desde el cuadro "desde".
    Devuelve None si la diferencia entre ancho y angosto es muy chica para confiar.
    """
    parte = anchos[desde:]
    alto_, bajo = float(np.percentile(parte, 90)), float(np.percentile(parte, 5))
    if alto_ - bajo < 0.05:   # casi no cambia: no se puede saber
        return None
    limite = (alto_ + bajo) / 2
    angosto = parte < limite
    tramos, i = [], 0
    while i < len(angosto):
        if angosto[i]:
            j = i
            while j < len(angosto) and angosto[j]:
                j += 1
            tramos.append([i, j - 1])
            i = j
        else:
            i += 1
    # Une los tramos separados por un salto corto (ruido) y descarta los muy cortos.
    unidos = []
    for t in tramos:
        if unidos and t[0] - unidos[-1][1] <= minimo:
            unidos[-1][1] = t[1]
        else:
            unidos.append(t)
    return [(desde + a, desde + b) for a, b in unidos if b - a + 1 >= minimo]


def claves_por_ancho(anchos: np.ndarray, fps: float, inicio: int) -> list[tuple[float, float]] | None:
    """
    Puntos de la vuelta según el ancho del tronco: ancho (frente) → angosto (perfil, 90°) →
    ancho (ESPALDA, 180°) → angosto (otro perfil, 270°) → ancho (frente, 360°).
    Funciona aunque el modelo gire más rápido o más lento en una parte de la vuelta.
    """
    n = len(anchos)
    suave = suavizar(anchos, round(0.3 * fps))
    tramos = tramos_angostos(suave, inicio, max(2, round(0.2 * fps)))
    if not tramos or len(tramos) < 2:
        return None
    (a1, b1), (a2, b2) = tramos[0], tramos[1]
    t90, t270 = (a1 + b1) / 2, (a2 + b2) / 2
    t180 = (b1 + a2) / 2                         # el medio del tramo ancho entre los dos perfiles
    t360 = min(n - 1, b2 + (a2 - b1) / 2)        # vuelve a estar de frente tanto después como la espalda tras el perfil
    puntos = [inicio, t90, t180, t270, t360]
    if any(b <= a for a, b in zip(puntos, puntos[1:])):
        return None
    return [(float(a), round(p / fps, 2)) for a, p in zip(ANGULOS_CLAVE, puntos)]


def calcular_claves(cap, fps: float, total: int) -> list[tuple[float, float]]:
    """
    "Calcular solo": busca cuándo empieza a girar y, con el ancho del tronco, dónde está de perfil,
    de espaldas y otra vez de frente. Si eso no se puede medir, busca cuándo vuelve a quedar de
    frente (la imagen se parece otra vez a la del principio) y reparte la vuelta en partes iguales.
    """
    cap.set(cv2.CAP_PROP_POS_FRAMES, 0)
    vistas, anchos = [], []
    while True:
        ok, img = cap.read()
        if not ok:
            break
        vistas.append(apariencia(img))
        anchos.append(ancho_en_cuadro(img))
    n = len(vistas)
    if n < 10:
        raise ErrorVideo("el video es demasiado corto")

    # Referencia: un cuadro un poco después del comienzo (los primeros a veces salen distintos por la compresión).
    referencia = min(n - 1, round(0.2 * fps))
    diferencia = np.array([np.mean(np.abs(v - vistas[referencia])) for v in vistas])
    maximo = float(diferencia.max())
    if maximo < 5:
        raise ErrorVideo("el modelo no se mueve en el video")

    # Empieza a girar: la primera vez que la imagen cambia de verdad y SIGUE cambiando (un cuarto de segundo),
    # así un salto suelto de un cuadro no cuenta como giro.
    umbral = max(4.0, 0.2 * maximo)
    sostener = max(1, round(0.25 * fps))
    inicio = next((i for i in range(referencia, n - sostener) if (diferencia[i:i + sostener] > umbral).all()), referencia)
    inicio = max(referencia, inicio - round(0.15 * fps))

    por_ancho = claves_por_ancho(np.array(anchos), fps, inicio)
    if por_ancho:
        return por_ancho

    # Vuelve a estar de frente: en el último tramo, el primer momento casi igual al principio.
    desde = inicio + int(0.6 * (n - inicio))
    tramo = diferencia[desde:]
    minimo = float(tramo.min())
    cerca = np.where(tramo <= minimo + 0.15 * (maximo - minimo))[0]
    fin = desde + int(cerca[0]) if len(cerca) else n - 1

    t0, t1 = inicio / fps, fin / fps
    return [(float(a), round(t0 + a / 360 * (t1 - t0), 2)) for a in ANGULOS_CLAVE]


def leer_claves(texto: str, duracion: float) -> list[tuple[float, float]]:
    try:
        pares = sorted((float(a), float(s)) for a, s in (p.split(":") for p in texto.split(",")))
    except ValueError as error:
        raise ErrorVideo(f"los puntos de la vuelta no son válidos ({texto})") from error
    if pares[0][0] != 0 or pares[-1][0] != 360:
        raise ErrorVideo("los puntos de la vuelta deben ir de frente (0°) a frente (360°)")
    segundos = [s for _, s in pares]
    if any(b <= a for a, b in zip(segundos, segundos[1:])):
        raise ErrorVideo("los puntos de la vuelta deben ir en orden (cada uno después del anterior)")
    if segundos[0] < 0 or segundos[-1] > duracion + 0.05:
        raise ErrorVideo("algún punto de la vuelta está fuera del video")
    return pares


# ---------------------------------------------------------------- revisiones

def silueta(mascara: np.ndarray) -> np.ndarray | None:
    """La silueta recortada a su caja y llevada a 64 × 128 (para comparar formas)."""
    filas = np.where(mascara.any(axis=1))[0]
    cols = np.where(mascara.any(axis=0))[0]
    if not len(filas) or not len(cols):
        return None
    recorte = mascara[filas[0]:filas[-1] + 1, cols[0]:cols[-1] + 1].astype(np.uint8) * 255
    return cv2.resize(recorte, (64, 128), interpolation=cv2.INTER_AREA) > 127


def parecido(a: np.ndarray | None, b: np.ndarray | None) -> float:
    if a is None or b is None:
        return 0.0
    union = np.logical_or(a, b).sum()
    return float(np.logical_and(a, b).sum() / union) if union else 0.0


def parte_de_arriba(mascara: np.ndarray) -> np.ndarray:
    filas = np.where(mascara.any(axis=1))[0]
    if not len(filas):
        return mascara
    return mascara[filas[0]:filas[0] + int(0.45 * (filas[-1] - filas[0])) + 1]


def revisar_vuelta(mascaras: list[np.ndarray]) -> list[str]:
    avisos = []
    n = len(mascaras)
    # Los perfiles: la foto con el tronco más angosto de cada mitad de la vuelta.
    anchos = np.array([ancho_tronco(m) for m in mascaras])
    i1 = int(np.argmin(anchos[:n // 2]))
    i2 = n // 2 + int(np.argmin(anchos[n // 2:]))
    # Se compara solo de la cintura para arriba (cabeza y pecho): las piernas cambian de postura al girar.
    perfil_1 = silueta(parte_de_arriba(mascaras[i1]))
    perfil_2 = silueta(parte_de_arriba(mascaras[i2]))
    if perfil_1 is not None and perfil_2 is not None:
        igual = parecido(perfil_1, perfil_2)
        espejo = parecido(perfil_1[:, ::-1], perfil_2)
        # En una vuelta completa, un perfil es el "espejo" del otro (miran a lados contrarios).
        if igual > espejo + 0.04:
            avisos.append("La vuelta parece incompleta: los dos perfiles miran al mismo lado "
                          "(¿el modelo gira y vuelve, en vez de dar una vuelta entera?). Revisa los puntos de la vuelta.")
    return avisos


def elegir_espalda(mascaras: list[np.ndarray]) -> int:
    """
    Cuál de las fotos del giro es la de ESPALDAS: la del medio del tramo ancho que hay entre los dos
    perfiles (tronco angosto). Si no se puede medir, la de la mitad de la vuelta (180°).
    """
    n = len(mascaras)
    anchos = suavizar(np.array([ancho_tronco(m) for m in mascaras]), 3)
    tramos = tramos_angostos(anchos, 0, 2)
    if tramos and len(tramos) >= 2:
        espalda = round((tramos[0][1] + tramos[1][0]) / 2)
        if 0 < espalda < n - 1:
            return espalda
    return n // 2


# ---------------------------------------------------------------- proceso principal

def procesar(video: Path, salida: Path, texto_claves: str | None, cantidad: int) -> dict:
    from rembg import new_session, remove

    cap, fps, total, ancho, alto = abrir(video)
    duracion = total / fps
    if duracion > DURACION_MAXIMA:
        raise ErrorVideo(f"el video dura {duracion:.0f} s; el máximo es 30 s (Flow hace videos de 8 s)")

    claves = leer_claves(texto_claves, duracion) if texto_claves else calcular_claves(cap, fps, total)
    angulos = [i * 360 / cantidad for i in range(cantidad)]
    tiempos = np.interp(angulos, [a for a, _ in claves], [s for _, s in claves])

    avisos = []
    if ancho < 720:
        avisos.append(f"El video es chico ({ancho} px de ancho): en pantallas grandes el giro se verá borroso. "
                      "Descárgalo de Flow en 1080p (no el que pasa por WhatsApp).")

    sesion = new_session("isnet-general-use")
    recortes, cajas, mascaras = [], [], []
    for n, t in enumerate(tiempos, 1):
        img = cv2.cvtColor(cuadro(cap, min(total - 1, max(0, round(t * fps)))), cv2.COLOR_BGR2RGB)
        foto = Image.fromarray(img)
        rgba = foto.convert("RGBA")
        rgba.putalpha(remove(foto, session=sesion, post_process_mask=True).getchannel("A"))
        alfa = np.asarray(rgba.getchannel("A")) > 40
        filas = np.where(alfa.any(axis=1))[0]
        cols = np.where(alfa.any(axis=0))[0]
        if not len(filas):
            raise ErrorVideo(f"en la foto {n} del giro no se encontró al modelo (¿el fondo es liso?)")
        cajas.append((filas[0], filas[-1], (cols[0] + cols[-1]) / 2))
        recortes.append(rgba)
        mascaras.append(alfa)
        progreso(n, cantidad + 2)
    cap.release()

    # ¿Se ven los pies? Si la silueta toca el borde de abajo en la mayoría de las fotos, no.
    sin_pies = float(np.mean([c[1] >= alto - 4 for c in cajas])) > 0.5
    if sin_pies:
        avisos.append("No se ven los pies del modelo: el giro se alineó con la cabeza arriba y el corte abajo. "
                      "En Flow pide \"cuerpo entero, con los pies\".")
    # Estos dos son problemas del GIRO (se ve mal): si aparecen, no se publica solo y la tienda revisa.
    # Los de arriba (video chico, sin pies) son solo consejos: el giro igual se puede mostrar.
    de_la_vuelta = revisar_vuelta(mascaras)
    final = parecido(silueta(mascaras[0]), silueta(mascaras[-1]))
    if final < 0.55:
        de_la_vuelta.append("Al final de la vuelta el modelo no queda parecido a como empezó: "
                            "revisa que el último punto sea cuando vuelve a estar de frente.")
    avisos += de_la_vuelta

    # Una sola escala y posición para todas (como una cámara fija): la mediana.
    arriba = float(np.median([c[0] for c in cajas]))
    centro = float(np.median([c[2] for c in cajas]))
    if sin_pies:
        escala = (ALTO - ARRIBA) / max(1.0, alto - arriba)
    else:
        abajo = float(np.median([c[1] for c in cajas]))
        escala = (ABAJO - ARRIBA) / max(1.0, abajo - arriba)

    def encuadrar(img: Image.Image) -> Image.Image:
        nuevo = img.resize((round(img.width * escala), round(img.height * escala)), Image.LANCZOS)
        lienzo = Image.new("RGBA", (ANCHO, ALTO), (0, 0, 0, 0))
        lienzo.alpha_composite(nuevo, (round(ANCHO / 2 - centro * escala), round(ARRIBA - arriba * escala)))
        return lienzo

    salida.mkdir(parents=True, exist_ok=True)
    for viejo in salida.glob("*.webp"):
        viejo.unlink()
    listos = [encuadrar(img) for img in recortes]
    for n, img in enumerate(listos, 1):
        img.save(salida / f"{n:03d}.webp", quality=84, method=4)
    progreso(cantidad + 1, cantidad + 2)
    listos[0].save(salida / "frente.webp", quality=88, method=4)
    espalda = elegir_espalda(mascaras)
    listos[espalda].save(salida / "espalda.webp", quality=88, method=4)
    progreso(cantidad + 2, cantidad + 2)

    return {
        "duracion": round(duracion, 2),
        "ancho": ancho,
        "alto": alto,
        "claves": [[a, s] for a, s in claves],
        "fotos": cantidad,
        "sin_pies": sin_pies,
        "avisos": avisos,
        "revisar": bool(de_la_vuelta),   # true = no publicar solo
        "foto_frente": 1,                # qué foto del giro (1…36) se usó de frente y de espaldas
        "foto_espalda": espalda + 1,
    }


def main() -> int:
    # En Windows la consola no usa UTF-8: sin esto, los acentos llegan rotos al panel.
    sys.stdout.reconfigure(encoding="utf-8")
    sys.stderr.reconfigure(encoding="utf-8")
    argumentos, opciones = [], {}
    resto = sys.argv[1:]
    while resto:
        a = resto.pop(0)
        if a.startswith("--"):
            opciones[a[2:]] = resto.pop(0) if resto and not resto[0].startswith("--") else "1"
        else:
            argumentos.append(a)
    if len(argumentos) != 2:
        print(__doc__, file=sys.stderr)
        return 1
    try:
        resultado = procesar(Path(argumentos[0]), Path(argumentos[1]), opciones.get("claves"), int(opciones.get("frames", 36)))
    except ErrorVideo as error:
        print(f"ErrorVideo: {error}", file=sys.stderr)
        return 1
    except Exception as error:  # noqa: BLE001 - el motivo se muestra en el panel
        print(f"{type(error).__name__}: {error}", file=sys.stderr)
        return 1
    print("RESULTADO " + json.dumps(resultado, ensure_ascii=False), flush=True)
    return 0


if __name__ == "__main__":
    sys.exit(main())
