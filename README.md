# CircleOne Login Logo

WordPress-lisäosa, joka näyttää kirjautumissivulla sivuston oman logon WordPressin logon tilalla. Lisäosassa ei ole asetuksia: logoksi tulee mediakirjaston kuva, jonka nimi on `login-logo`.

Lisäosa tunnettiin aiemmin nimellä Really Simple Login Logo (`rs-login-logo`).

## Käyttö

1. Lataa `circleone-login-logo.zip` [uusimmasta julkaisusta](https://github.com/CircleOneFI/circleone-login-logo/releases/latest) ja asenna se WordPressin lisäosahallinnasta.
2. Aktivoi lisäosa.
3. Lataa logo mediakirjastoon tiedostonimellä `login-logo`, esimerkiksi `login-logo.png`.

Logo linkittää sivuston etusivulle, ja linkin tekstinä on sivuston nimi. Jos `login-logo`-kuvaa ei ole, kirjautumissivulla näkyy WordPressin oma logo.

Kuva haetaan sen lyhytnimen (slug) perusteella. Jos lataat uuden kuvan samalla tiedostonimellä, WordPress antaa sille lyhytnimen `login-logo-2`, ja lisäosa käyttää edelleen vanhaa kuvaa. Poista siis vanha kuva ennen kuin lataat uuden.

| Vaatimus | Versio |
|---|---|
| WordPress | 6.2 tai uudempi |
| PHP | 8.1 tai uudempi |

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

Jos laskettu korkeus ei sovi, sen voi vaihtaa suodattimella teeman `functions.php`-tiedostossa:

```php
add_filter( 'circleone_login_logo_height', fn (): int => 90 );
```

Suodatin saa toisena parametrinaan kuvan liitetunnuksen.

## Toisen kuvan käyttö

Suodattimella `circleone_login_logo_attachment_id` logoksi voi valita muun kuin `login-logo`-nimisen kuvan. Esimerkki käyttää teeman logoa silloin, kun erillistä kirjautumislogoa ei ole:

```php
add_filter(
	'circleone_login_logo_attachment_id',
	fn ( int $id ): int => $id ?: (int) get_theme_mod( 'custom_logo' )
);
```

## Päivitykset

Lisäosa hakee päivitykset tämän repon GitHub-julkaisuista. Uusi versio näkyy WordPressin Päivitykset-sivulla samalla tavalla kuin muidenkin lisäosien päivitykset, ja sen voi asentaa sieltä.

Lisäosa kysyy uusinta julkaisua GitHubin rajapinnasta silloin, kun WordPress tarkistaa päivitykset. Vastaus pidetään muistissa tunnin. Päivitykset-sivun ”Tarkista uudelleen” tyhjentää muistin heti.

## Siirtyminen Really Simple Login Logosta

Asenna tämä lisäosa ja poista vanha `rs-login-logo` käytöstä. Sama `login-logo`-kuva kelpaa sellaisenaan. Vanhassa versiossa logon korkeus oli kiinteä, uudessa se lasketaan kuvasta, joten logo voi näkyä hieman eri kokoisena kuin ennen.

## Kehitys

Testit ajetaan pelkällä PHP:llä, WordPressiä tai Composeria ei tarvita:

```bash
php tests/run.php
```

GitHub Actions ajaa samat testit PHP-versioilla 8.1, 8.3 ja 8.5 jokaisesta `main`-haaran muutoksesta ja pull requestista. Se rakentaa myös asennettavan zip-paketin, jonka voi ladata ajon artifaktina.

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
