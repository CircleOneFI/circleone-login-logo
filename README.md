# CircleOne Kirjautumislogo

WordPress-lisäosa, joka tekee kirjautumissivusta tunnistettavan: WordPressin logon tilalla näkyy sivuston oma logo, joten näet aina, mille sivustolle olet kirjautumassa. Se helpottaa käyttöä ja parantaa turvallisuutta, koska tunnukset eivät päädy vahingossa väärälle sivustolle.

Lisäosassa ei ole asetuksia: logoksi tulee mediakirjaston kuva, jonka nimi on `login-logo`.

## Käyttö

1. Lataa `circleone-login-logo.zip` [uusimmasta julkaisusta](https://github.com/CircleOneFI/circleone-login-logo/releases/latest) ja asenna se WordPressin lisäosahallinnasta.
2. Aktivoi lisäosa.
3. Lataa logo mediakirjastoon tiedostonimellä `login-logo`, esimerkiksi `login-logo.png`.

Logo linkittää sivuston etusivulle, ja linkin tekstinä on sivuston nimi. Jos `login-logo`-kuvaa ei ole, kirjautumissivulla näkyy WordPressin oma logo.

Kuva haetaan sen lyhytnimen (slug) perusteella. Jos lataat uuden kuvan samalla tiedostonimellä, WordPress antaa sille lyhytnimen `login-logo-2`, ja lisäosa käyttää edelleen vanhaa kuvaa. Poista siis vanha kuva ennen kuin lataat uuden.

| Vaatimus | Versio |
|---|---|
| WordPress | 7.2 tai uudempi |
| PHP | 8.4 tai uudempi |

## Logon koko

Lisäosa laskee logon korkeuden kuvan omasta kuvasuhteesta, joten korkeutta ei tarvitse säätää käsin. Kuva pienennetään mahtumaan kirjautumislaatikkoon, joka on 320 pikseliä leveä. Korkeutta logo saa enintään 200 pikseliä. Bittikarttakuvaa (PNG, JPEG, WebP) ei koskaan suurenneta alkuperäistä kokoaan isommaksi.

SVG-kuvalla ei ole todellista pikselikokoa. Se skaalataan siksi täyttämään 320 × 130 pikselin alue, tarvittaessa myös suuremmaksi.

| Kuva | Logon korkeus sivulla |
|---|---|
| PNG, 640 × 200 | 100 px |
| PNG, 150 × 60 | 60 px |
| PNG, 2000 × 2000 | 200 px |
| SVG, 80 × 54 | 130 px |
| SVG, 300 × 60 | 64 px |
| Koko ei tiedossa | 130 px |

Jos laskettu korkeus ei sovi, sen voi vaihtaa suodattimella `circleone_login_logo_height`, katso [Koukut](#koukut).

## Koukut

Lisäosassa on kaksi suodatinta. Ne lisätään teeman `functions.php`-tiedostoon tai omaan lisäosaan.

| Suodatin | Parametrit | Palauttaa |
|---|---|---|
| `circleone_login_logo_attachment_id` | `int $attachment_id`: `login-logo`-kuvan liitetunnus tai 0, jos kuvaa ei ole | logona käytettävän kuvan liitetunnus, 0 jättää WordPressin logon |
| `circleone_login_logo_height` | `int $height`: laskettu korkeus pikseleinä, `int $attachment_id`: näytettävän kuvan liitetunnus | logon korkeus pikseleinä |

### Sivuston oman logon käyttö

Jos sivustolle on jo asetettu logo teeman mukauttimessa, erillistä `login-logo`-kuvaa ei tarvita. Esimerkki käyttää teeman logoa silloin, kun `login-logo`-kuvaa ei ole:

```php
add_filter(
	'circleone_login_logo_attachment_id',
	fn ( int $attachment_id ): int => $attachment_id ?: (int) get_theme_mod( 'custom_logo' )
);
```

### Korkeuden vaihto

```php
add_filter( 'circleone_login_logo_height', fn (): int => 90 );
```

Korkeuden voi asettaa myös kuvakohtaisesti toisen parametrin avulla:

```php
add_filter(
	'circleone_login_logo_height',
	fn ( int $height, int $attachment_id ): int => 123 === $attachment_id ? 90 : $height,
	10,
	2
);
```

### Kielivalikon piilotus

Kirjautumissivun alareunan kielivalikko tulee WordPressistä, ei tästä lisäosasta. Sen saa pois WordPressin omalla suodattimella:

```php
add_filter( 'login_display_language_dropdown', '__return_false' );
```

## Päivitykset

Lisäosa hakee päivitykset tämän repon GitHub-julkaisuista. Uusi versio näkyy WordPressin Päivitykset-sivulla samalla tavalla kuin muidenkin lisäosien päivitykset, ja sen voi asentaa sieltä.

Lisäosa kysyy uusinta julkaisua GitHubin rajapinnasta silloin, kun WordPress tarkistaa päivitykset. Vastaus pidetään muistissa tunnin. Päivitykset-sivun ”Tarkista uudelleen” tyhjentää muistin heti.

## Kehitys

Testit ajetaan pelkällä PHP:llä, WordPressiä tai Composeria ei tarvita:

```bash
php tests/run.php
```

GitHub Actions ajaa samat testit PHP-versioilla 8.4 ja 8.5 jokaisesta `main`-haaran muutoksesta ja pull requestista. Se rakentaa myös asennettavan zip-paketin, jonka voi ladata ajon artifaktina.

Hakemistorakenne:

```
circleone-login-logo.php            logon haku, koon laskenta ja kirjautumissivun koukut
includes/class-github-updater.php   päivitysten haku GitHub-julkaisuista
tests/                              testit ja WordPress-funktioiden korvikkeet
bin/build-zip.sh                    rakentaa asennettavan zip-paketin
.github/workflows/                  testit (ci.yml) ja julkaisu (release.yml)
```

### Uuden version julkaisu

1. Vaihda versionumero tiedostoon `circleone-login-logo.php` (rivi `Version`) ja tiedostoon `readme.txt` (rivi `Stable tag`).
2. Kirjaa muutokset `readme.txt`-tiedoston Changelog-osioon uuden version otsikon alle. Niistä tulee julkaisun kuvaus.
3. Tee commit ja työnnä versiotagi:

```bash
git tag v2.0.1
git push origin main v2.0.1
```

Tagi käynnistää julkaisun. Työnkulku tarkistaa, että tagi vastaa molempia versionumeroita, ajaa testit, rakentaa zip-paketin ja julkaisee sen GitHub-julkaisuna. Asennetut lisäosat löytävät uuden version seuraavassa päivitystarkistuksessa.

## Lisenssi

Lisäosa on vapaa ohjelmisto, ja sen lisenssi on GNU General Public License, versio 2 tai uudempi (GPL-2.0-or-later), sama kuin WordPressin. Katso [LICENSE](LICENSE).

Copyright © 2018–2026 CircleOne / Teemu Jönkkäri.
