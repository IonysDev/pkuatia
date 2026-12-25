# Publicar PKuatia en Packagist

Guía de pasos **manuales** para el mantenedor del paquete. Un agente puede preparar la versión y los textos, pero el
merge a `main`, el tag y la release los decide el mantenedor.

- Paquete de Composer: **`ionysdev/pkuatia`**
- Repositorio: **https://github.com/IonysDev/pkuatia**

En los comandos, `X.Y.Z` es la versión que se publica (sin la `v`) y `X.Y`, sus dos primeros números.

El orden de cada release es: preparar la versión en `dev` → PR de `dev` a `main` → merge → tag y release sobre ese
merge → comprobar en Packagist. La versión y el CHANGELOG van **antes** del PR a `main`: el tag tiene que apuntar a un
commit que ya los tenga.

---

## Antes de publicar

Todo esto se hace en `dev`, antes de abrir el PR a `main`:

1. **`dev` al día con `main`.** `main` puede recibir commits que no pasaron por `dev` (una corrección directa, un PR de
   Dependabot). Si el segundo comando lista algo, traerlo a `dev` con un merge de `main` antes de seguir:

   ```bash
   git fetch origin
   git log --no-merges --oneline origin/dev..origin/main
   ```

2. **`Constants::PKUATIA_VERSION`** igual a `X.Y.Z` (`src/Core/Constants.php`).
3. **`CHANGELOG.md`** con la sección de la versión completa y fechada: el encabezado `## [X.Y.Z] — No publicado` pasa a
   `## [X.Y.Z] — AAAA-MM-DD`, con la fecha real de la release.
4. **`composer.json`**: revisar `name`, `description`, `license` y `require` (PHP y extensiones), y que no haya secretos
   ni rutas locales. `composer validate --strict` tiene que pasar. No lleva `version`: la da el tag.
5. **Tests de sincronía en local.** Correr la suite completa con el clon de ekuat-ia en `docs/sifen-ai`, puesto en el
   commit que citan los catálogos (`// ekuat-ia @ <commit>` en su cabecera), sin tests omitidos ni incompletos: el CI no
   tiene el clon y esa parte no corre allí. Cómo hacerlo y qué esperar si ese commit todavía no está en GitHub:
   [CONTRIBUTING.md](../CONTRIBUTING.md#tests-que-dependen-de-docssifen-ai).
6. **CI en verde en `dev`** — workflow `.github/workflows/ci.yml`: `composer validate`, lint, PHPUnit y PHPStan en PHP
   8.1 a 8.4 (8.5 como experimental), más estilo (php-cs-fixer), cobertura mínima y `composer audit` en el job de 8.3.
   No corre el smoke test ni la parte de los tests de sincronía que necesita ekuat-ia (punto 5).

Este repositorio **no versiona `composer.lock`** (es una librería): Packagist y cada consumidor resuelven las
dependencias al instalar.

---

## Publicar una versión

Con [Antes de publicar](#antes-de-publicar) completo y `dev` pusheado:

1. **PR de `dev` a `main`**, y esperar el CI en verde:

   ```bash
   gh pr create --base main --head dev --title "Release X.Y.Z"
   gh pr checks --watch
   ```

2. **Merge con commit de merge** (ni squash ni rebase: `dev` y `main` tienen que compartir la historia):

   ```bash
   gh pr merge --merge
   ```

3. **Tag anotado sobre el merge**, con el prefijo `v`:

   ```bash
   git fetch origin
   git grep PKUATIA_VERSION origin/main -- src/Core/Constants.php   # tiene que decir X.Y.Z
   git tag -a vX.Y.Z origin/main -m "PKuatia X.Y.Z"
   git push origin vX.Y.Z
   ```

   Un tag publicado no se mueve ni se reutiliza: si algo salió mal, se publica la versión siguiente.

4. **GitHub Release**, con la sección de la versión del CHANGELOG como notas (sin su encabezado `## [X.Y.Z]`), guardada
   en un archivo fuera del repositorio:

   ```bash
   gh release create vX.Y.Z --verify-tag --title vX.Y.Z --notes-file <archivo>
   ```

5. **Comprobar en Packagist** que aparezca `X.Y.Z` en la [ficha del paquete](https://packagist.org/packages/ionysdev/pkuatia).
   El webhook la indexa en segundos; si no aparece, botón **Update** de la ficha. Después, en una carpeta vacía:

   ```bash
   composer require "ionysdev/pkuatia:^X.Y"
   composer show ionysdev/pkuatia   # versions : * vX.Y.Z
   ```

   Tiene que resolver la versión publicada sin `minimum-stability: dev`.

6. **`dev` al día con el merge**, para que la próxima fase parta de `main`:

   ```bash
   git checkout dev
   git merge --ff-only origin/main
   git push origin dev
   ```

Para una versión **pre-release** (por ejemplo, `X.Y.Z-beta1`), Packagist la indexa igual, pero quien la instale necesita
`minimum-stability: beta` o pedirla en su `composer.json`
([documentación de Composer](https://getcomposer.org/doc/articles/versions.md)).

---

## Alta del paquete (una sola vez)

Ya está hecho para `ionysdev/pkuatia`. Queda como referencia por si hay que repetirlo.

### Cuenta y registro

1. Ir a [packagist.org](https://packagist.org/) y registrarse (o iniciar sesión). Conviene vincular la cuenta de GitHub
   en el perfil, para simplificar el webhook.
2. **Submit** / **Add package** con la URL `https://github.com/IonysDev/pkuatia`. Packagist lee `composer.json` y crea la
   ficha. El repositorio tiene que ser público.

En la ficha tienen que aparecer el nombre `ionysdev/pkuatia`, la licencia MIT y la rama por defecto (`main`).

### Auto-actualización (webhook GitHub ↔ Packagist)

Sin esto, cada release nueva hay que refrescarla a mano en Packagist.

- **Integración oficial (recomendada):** en la ficha del paquete, **Setup GitHub Hook**, y autorizar a Packagist en
  GitHub si lo pide.
- **Webhook manual:** en GitHub, **Settings** → **Webhooks** → **Add webhook**, con la URL y el token que da Packagist,
  content type `application/json` y el evento **Just the push event**.

Para probarlo, después de un push a `main` tiene que cambiar la fecha de "Last update" de la ficha.

---

## Problemas frecuentes

| Síntoma | Qué revisar |
|--------|-------------|
| Packagist no ve el repositorio | Que sea público, la URL exacta y los permisos de la cuenta |
| No aparece la versión nueva | ¿El tag está en `origin`? ¿El webhook está activo? Botón **Update** en Packagist |
| `composer require` solo encuentra `dev-main` | Falta el tag, o es de una pre-release |
| `vendor/bin/pkuatia version` no dice la versión del tag | `PKUATIA_VERSION` no se subió antes del PR a `main`: corregirlo y publicar la versión siguiente |
| Error de autoload PSR-4 en Linux | Nombres de archivo o de clase con distintas mayúsculas (Linux las distingue) |

---

## Referencias

- [Packagist — About](https://packagist.org/about)
- [Composer — Publicar paquetes](https://getcomposer.org/doc/02-libraries.md#publishing-to-packagist)
- [Semantic Versioning](https://semver.org/lang/es/)
