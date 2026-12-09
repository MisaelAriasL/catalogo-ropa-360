"""
Procesa UNA foto de prenda para el catálogo (la usa el panel, en segundo plano).

    python herramientas/procesar-foto.py ENTRADA SALIDA [--sin-quitar-fondo]

ENTRADA  foto original (jpg, png o webp) tal como la subió la tienda
SALIDA   archivo .webp que se muestra en el catálogo (lado más largo: 1200 px como máximo)

Qué hace (lo mismo que preparar-prendas.py del catálogo estático, pero para una sola foto):
  1. Quita el fondo con rembg (modelo isnet-general-use).
  2. Se queda solo con las piezas grandes (prenda, short, pantalón) y borra manchas sueltas.
  3. Recorta JUSTO al contorno de la prenda y le deja un margen chico e igual para todas (4 %).
     Así cualquier prenda —un deportivo completo (casi cuadrado), un juego de fútbol o una polera—
     llena igual el recuadro y la ventana del catálogo, sin quedar chica dentro de un lienzo vacío.
Con --sin-quitar-fondo solo recorta el borde y achica (para fotos que ya vienen sin fondo).

Termina con código 0 si salió bien. Si falla, escribe el motivo en la salida de errores
y termina con código 1 (el panel muestra ese mensaje).
"""
import sys
from pathlib import Path

import numpy as np
from PIL import Image, ImageOps

MARGEN = 0.04       # margen alrededor de la prenda (4 % del lado más largo), igual en todas
LADO_FINAL = 1200   # lado más largo de la foto final, como máximo
LADO_MAXIMO = 2000  # fotos más grandes se achican antes de procesar (más rápido, igual calidad final)


def limpiar(img: Image.Image) -> Image.Image:
    """Deja solo las piezas grandes (borra logos sueltos y manchas) y recorta al contenido."""
    from scipy import ndimage

    a = np.asarray(img).copy()
    mascara = a[:, :, 3] > 100
    etiquetas, n = ndimage.label(mascara)
    if n > 1:
        areas = ndimage.sum(mascara, etiquetas, range(1, n + 1))
        grandes = [i + 1 for i, area in enumerate(areas) if area >= areas.max() * 0.12]
        a[~np.isin(etiquetas, grandes), 3] = 0
    limpio = Image.fromarray(a)
    caja = limpio.getchannel("A").point(lambda v: 255 if v > 20 else 0).getbbox()
    return limpio.crop(caja) if caja else limpio


def encuadrar(img: Image.Image) -> Image.Image:
    """La prenda recortada a su contorno + un margen igual en todo el borde; lado largo de 1200 px como máximo."""
    caja = img.getchannel("A").point(lambda v: 255 if v > 20 else 0).getbbox()
    if caja:
        img = img.crop(caja)
    margen = max(1, round(max(img.size) * MARGEN))
    lienzo = Image.new("RGBA", (img.width + 2 * margen, img.height + 2 * margen), (0, 0, 0, 0))
    lienzo.alpha_composite(img, (margen, margen))
    if max(lienzo.size) > LADO_FINAL:
        lienzo.thumbnail((LADO_FINAL, LADO_FINAL), Image.LANCZOS)
    return lienzo


def procesar(entrada: Path, salida: Path, quitar_fondo: bool) -> None:
    img = ImageOps.exif_transpose(Image.open(entrada))  # respeta la rotación de las fotos de celular
    img.thumbnail((LADO_MAXIMO, LADO_MAXIMO), Image.LANCZOS)

    if quitar_fondo:
        from rembg import new_session, remove

        rgb = img.convert("RGB")
        mascara = remove(rgb, session=new_session("isnet-general-use"), post_process_mask=True).getchannel("A")
        sin_fondo = rgb.convert("RGBA")
        sin_fondo.putalpha(mascara)  # el color sale siempre de la foto original; rembg solo da la máscara
        img = limpiar(sin_fondo)
        if img.getchannel("A").getbbox() is None:
            raise ValueError("no se encontró la prenda en la foto (quedó vacía al quitar el fondo)")
    else:
        img = img.convert("RGBA")

    salida.parent.mkdir(parents=True, exist_ok=True)
    temporal = salida.with_suffix(".tmp.webp")
    encuadrar(img).save(temporal, "WEBP", quality=88, method=4)
    temporal.replace(salida)  # se escribe aparte y se mueve: nunca queda un archivo a medias


def main() -> int:
    # En Windows la consola no usa UTF-8: sin esto, los acentos llegan rotos al panel.
    sys.stdout.reconfigure(encoding="utf-8")
    sys.stderr.reconfigure(encoding="utf-8")
    argumentos =[a for a in sys.argv[1:] if not a.startswith("--")]
    if len(argumentos) != 2:
        print(__doc__, file=sys.stderr)
        return 1
    entrada, salida = Path(argumentos[0]), Path(argumentos[1])
    try:
        procesar(entrada, salida, quitar_fondo="--sin-quitar-fondo" not in sys.argv)
    except Exception as error:  # noqa: BLE001 - el mensaje se muestra en el panel
        print(f"{type(error).__name__}: {error}", file=sys.stderr)
        return 1
    print(f"listo: {salida}")
    return 0


if __name__ == "__main__":
    sys.exit(main())
