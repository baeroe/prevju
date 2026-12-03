# Design-Richtung

**Produkt**: Admin für prevju. Eine Person lädt HTML-Entwürfe hoch und schickt dem Kunden einen Link, optional mit Passwort. Gegenentwurf zu „Dateien per WeTransfer schicken“.
**Modus**: Product (Admin). Die Kunden-Passwortseite ist der einzige Screen, den Fremde sehen; gleiche Tokens, gleiche Ruhe.
**Richtung**: Proof Sheet — die App ist ein Andruckbogen. Jeder Entwurf ist ein Nutzen auf dem Bogen, gerahmt von Schneidmarken. Passt, weil prevju genau das digital macht: Entwürfe zur Freigabe vorlegen.
**Referenz**: keine

## Tokens

```css
/* light-dark(hell, dunkel): gewählt über color-scheme. Dunkel: Tinte und Papier tauschen die Rollen, kein reines Schwarz. */
:root {
  --paper:       light-dark(oklch(0.968 0.003 95), oklch(0.20 0.02 255));    /* Bogen, Seitenhintergrund */
  --sheet:       light-dark(oklch(0.993 0.002 95), oklch(0.24 0.02 255));    /* Flächen: Inputs, Dialoge, Preview-Rahmen; dunkel heller als paper */
  --ink:         light-dark(oklch(0.23 0.025 255), oklch(0.94 0.005 95));    /* Text, Schneidmarken, Rahmen aktiv */
  --ink-muted:   light-dark(oklch(0.50 0.015 255), oklch(0.72 0.012 255));   /* Sekundärtext */
  --hairline:    light-dark(oklch(0.86 0.006 255), oklch(0.34 0.015 255));   /* Trenner, Rahmen ruhend */
  --signal:      oklch(0.70 0.19 45);     /* Signal-Orange, beide Modi: nur Primäraktion, Hover-Schneidmarken, Fortschritt */
  --signal-ink:  oklch(0.23 0.025 255);   /* Text auf Signal, beide Modi: Tinte, nicht Weiß (Kontrast) */
  --danger:      light-dark(oklch(0.55 0.20 25), oklch(0.68 0.19 25));

  --font-display: "Instrument Sans", ui-sans-serif, sans-serif;
  --font-mono:    "JetBrains Mono", ui-monospace, monospace;

  --radius: 0;
  --dur: 120ms;
  --ease: steps(3, end);  /* Schneidmarken */
  color-scheme: light dark;               /* System: folgt dem Gerät */
}
:root[data-theme="light"] { color-scheme: light; }   /* Umschalter im Admin */
:root[data-theme="dark"]  { color-scheme: dark; }
```

Jeder Wert steht nur einmal, so wie in `resources/css/app.css`. `data-theme` rendert der Server auf `<html>` aus dem Cookie `theme`. Lightning CSS löst `light-dark()` im Build für ältere Browser auf.

Farben nur über Tokens, keine `dark:`-Klassen in Komponenten (Tailwinds `dark:` hört nur auf die Media Query, den Umschalter erreicht es nicht). Ausnahme: das iframe der Vorschau bleibt `bg-white` mit `color-scheme: light`, damit Entwürfe in jedem Modus hell erscheinen (Firefox, Safari; Chromium reicht `prefers-color-scheme` trotzdem durch, Stand 159).

Spacing: Tailwind-Skala (4px-Raster), keine freien Werte. Keine Schatten. Keine Rundung, nirgends.

## Typo-Regeln

- Instrument Sans für alles, was Sprache ist: 400 Fließtext, 500 Namen, 600 Seitentitel (tracking −0.02em, leading 1.1).
- JetBrains Mono **nur** für echte Maschinenwerte: Links, Slugs, Dateipfade, Dateianzahl. Nie für Labels oder Deko.
- Satzschreibung, keine Großbuchstaben-Labels, keine Eyebrows über Überschriften.
- Metadaten stehen in eigenen Spans mit Abstand, nicht mit Mittelpunkten verkettet.

## Das eine markante Element

Schneidmarken (`CropMarks`): vier Winkel außerhalb der Ecken jeder Vorschau, des Login-Bogens und der Kunden-Passwortseite. Hairline in Tinte. Beim Hover einer Card rücken sie 3px nach außen und werden Signal-Orange (steps, 120ms). Sonst nirgends Deko.

## Motion

120ms, `steps()` für Schneidmarken, alles andere instant bzw. Opazität. Kein Fade-Rise beim Laden. `prefers-reduced-motion`: Schneidmarken bewegen sich nicht, nur Farbe.

## No-Gos

- Gerundete Ecken, Schatten, Gradients.
- Mono als Label-Font, ALL-CAPS-Labels, „A · B · C“-Meta-Strings, „→“ an Buttons.
- Weißer Text auf Signal-Orange (Kontrast < 4.5).
- Zweiter Akzent. Danger ist semantisch und erscheint nur bei destruktiven Aktionen.

## Entscheidungen

- 2026-09-25: Richtung Proof Sheet gewählt (Nutzer).
- 2026-09-25: Sites als Cards mit Live-Vorschau (Nutzerwunsch). Vorschau = skaliertes, nicht interaktives iframe der echten Site, kein Screenshot-Dienst im Container.
- 2026-09-25: Signal-Buttons mit Tinte statt Weiß beschriftet — Weiß auf Orange fällt durch den Kontrast.
- 2026-09-25: Fokusring in Tinte statt Signal-Orange — Orange auf Papier erreicht keine 3:1 für Fokus-Indikatoren (web-design-guidelines, A11y sticht DESIGN.md).
- 2026-10-01: Projekte als Cards wie Sites; die Vorschau blättert alle 4 s durch die Sites des Projekts (Nutzerwunsch). Pausiert bei Hover/Fokus, steht bei reduzierter Bewegung still. Unter `sm` zeigen „Neues Projekt“/„Neue Site“ im Header nur das Icon.
- 2026-10-01: Admin zweisprachig (en/de), Default Englisch. Sprachumschalter „EN DE“ als schlichte Textlinks: im Header vor MCP, auf Login-, Passwort- und Kundenseite oben rechts. Aktive Sprache in Tinte, die andere gedämpft. Unter `sm` werden Header-Abstände kleiner, damit alles auf 375 px passt.
- 2026-10-01: Projekte und Sites als eigene Seiten (Nav im Header, auf dem Handy als zweite Zeile). Sites-Seite mit Projekt-Sidebar als Filter und Drop-Ziel; Klick-Alternative ist das Projekt-Label auf jeder Card (WCAG 2.5.7). Varianten und Recherche: Artifact „prevju Projektzuordnung“.
- 2026-11-28: Dark Mode nach Geräteeinstellung (`prefers-color-scheme`) für alles, was prevju selbst zeichnet: Admin, Login, Passwort- und Projektseite. Gleiche Richtung, nur andere Token-Werte; Entwürfe bleiben unangetastet, Kachel-Vorschauen zeigen sie hell (Firefox, Safari). Dass Chromium den dunklen Modus des Admins an Entwürfe mit eigenem Darkmode weiterreicht, ist bewusst hingenommen: kein CSS-Weg dagegen, und Entwürfe einzufärben widerspräche „Entwürfe bleiben unangetastet“. Kontrast gemessen (PREV-2). Löst „bewusst nicht gebaut“ ab.
- 2026-11-28: Umschalter System/Hell/Dunkel nur im Admin: Icon-Button (Monitor/Sonne/Mond je nach Modus) neben „EN DE“, Menü mit drei Links und Häkchen am aktuellen Modus. Gemerkt per Cookie, der Server rendert `data-theme`, deshalb kein Aufblitzen und die Passwortseite geht ohne JS. Unter `sm` sitzt der Umschalter rechts in der Nav-Zeile, oben ist bei 375 px kein Platz mehr. Kundenseiten bekommen keinen Umschalter (PREV-4).
- 2026-12-03: Ansicht um den Entwurf (`pages/review.tsx`, PREV-6): eine schmale Leiste (h-12, Hairline unten) über dem Entwurf, der den Rest des Fensters füllt. Keine Schneidmarken, kein Rahmen um den Entwurf: hier zählt der Entwurf, nicht der Bogen. Der Name der Site ist zugleich der Umschalter (Menü mit Häkchen an der aktuellen Site), das spart auf 375 px eine eigene Schaltfläche; der Projektname zeigt unter `sm` nur den Pfeil. Das iframe bleibt `bg-white` mit `color-scheme: light dark`: der Entwurf folgt dem Gerät wie beim direkten Öffnen, nicht dem Modus von prevju. „Anmelden“ ist ein gedämpfter Textlink, kein Button.
- 2026-12-03: Kommentare in der Ansicht (PREV-7): Panel rechts (`sm:w-80`, `lg:w-96`, Hairline links, `bg-sheet`), unter `sm` ein Blatt über dem Entwurf, das die Leiste frei lässt. Ein- und ausklappen über das Sprechblasen-Symbol in der Leiste, daneben die Zahl offener Kommentare in Mono (Maschinenwert). Threads durch Hairlines getrennt, Antworten eingerückt mit Hairline links. Die Rolle (Team, Agent, Gast) steht als kleiner gerahmter Text neben dem Namen, getrennt vom frei eingetippten Namen. Nummer `#12` in Mono. „Intern“/„Für Kunden“ als gedämpfte Zeile über dem Thread, kein Farbcode: Signal bleibt der Primäraktion „Senden“ vorbehalten. Erledigte in einem `<details>` am Ende. Im Admin: Schalter „Kunden dürfen kommentieren“ als Checkbox (`accent-ink`), offene Kommentare auf Karte und Site-Seite in Tinte statt gedämpft, weil sie eine Aufgabe sind.
- 2026-12-03: Stellen markieren (PREV-8): Fadenkreuz-Button in der Leiste, aktiv als Signal-Fläche (er ist in dem Moment die Primäraktion). Im Markiermodus rahmt die Ansicht das Element unter dem Zeiger mit 2px Signal (wie die Hover-Schneidmarken), ein Hinweis in Tinte auf Papier liegt unten über dem Entwurf. Pins: eckig, `h-6`, Nummer in Mono, Tinte mit 2px Papierrahmen (lesbar auf hellen wie dunklen Entwürfen), der gewählte Pin in Signal mit `signal-ink`. Gewählter Kommentar in der Liste auf `bg-paper`. Die Stelle unter einem Kommentar: Pin-Symbol plus Text gedämpft, ohne Text das Tag in Mono (Maschinenwert). Fremde Seite im iframe: Leiste in `bg-sheet` mit Hinweis und „Zurück zum Entwurf“ (Outline-Button).
