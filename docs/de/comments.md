# Kommentare

In der [Ansicht um den Entwurf](/de/projects#die-ansicht-um-den-entwurf) schreiben du und dein Kunde Kommentare neben den Entwurf. Du kommentierst für dich und deine Agenten; Kunden kommentieren nur, wenn du es für die Site einschaltest.

![Die Ansicht mit Kommentaren: ein Kommentar des Kunden mit einer Antwort vom Team](/screenshots/de/comments.png)

## Kommentieren

Öffne die Ansicht (**Ansicht öffnen** auf der Site-Seite oder `review_url`). Das Sprechblasen-Symbol in der Leiste öffnet die Kommentare: am Rechner neben dem Entwurf, auf dem Handy als Blatt darüber.

- **Kommentar:** nur Text, Zeilenumbrüche bleiben, keine Formatierung. Jeder Kommentar hat eine Nummer (`#12`), damit man sich darauf beziehen kann.
- **Antworten:** jeder Kommentar nimmt Antworten, eine Ebene tief.
- **Erledigt:** als Admin markierst du einen Kommentar als erledigt. Erledigte klappen unter **Erledigt** zusammen. Eine Antwort von dir oder vom Kunden öffnet ihn wieder.
- **Löschen:** als Admin löschst du einen Kommentar samt Antworten oder eine einzelne Antwort. Fünf Sekunden lang lässt sich das rückgängig machen.

Scheitert das Senden (Sitzung abgelaufen, zu viele Kommentare in einer Minute, keine Verbindung), bleibt der Text im Feld, und eine Meldung sagt, was zu tun ist.

## Stellen markieren

Ein Kommentar kann auf eine Stelle im Entwurf zeigen statt auf die ganze Seite.

![Eine markierte Stelle: nummerierte Pins auf dem Entwurf, der gewählte in Orange, die markierte Stelle über dem Kommentarfeld](/screenshots/de/comments-place.png)

1. Klicke auf das Fadenkreuz in der Leiste (**Stelle markieren**). Unten steht, was zu tun ist, **Esc** bricht ab.
2. Fahre über den Entwurf: das Element unter dem Zeiger bekommt einen Rahmen. Klicke es an. Links öffnen sich nicht, und die Buttons des Entwurfs reagieren nicht, solange du markierst.
3. Das Panel zeigt die markierte Stelle über dem Kommentarfeld, das × entfernt sie. Schreiben, senden.

Auf dem Entwurf zeigt jeder offene Kommentar mit Stelle einen Pin mit seiner Nummer (`#12`). Ein Klick auf den Pin wählt den Kommentar in der Liste. Ein Klick auf die Stelle unter einem Kommentar in der Liste öffnet dessen Seite im Entwurf und scrollt dorthin. Pins gibt es nur für offene Kommentare der Seite, die gerade offen ist; ein erledigter zeigt sich, solange er gewählt ist.

prevju merkt sich die Seite (auch Routen von Single-Page-Apps) und das Element: einen Selektor, sein öffnendes Tag und seinen Text. Ändert sich der Entwurf mit **Ersetzen**, findet prevju das Element über seinen Text wieder, auch wenn es verschoben ist. Ist es weg, versteckt oder zugeklappt, bleibt der Kommentar in der Liste, mit **Stelle gerade nicht zu sehen** und dem gemerkten Text.

Auf dem Handy blendet das Markieren das Panel aus; du scrollst wie gewohnt und tippst auf die Stelle.

**Tastatur:** Markieren braucht Maus oder Finger. Schreib stattdessen einen allgemeinen Kommentar; Pins sind Buttons mit Namen („Kommentar #12“).

### Grenzen

- **Deaktivierte Buttons** melden keinen Klick und lassen sich nicht markieren. Markiere das Element drumherum.
- **Eingebettete Seiten** (Karten, Videos, andere iframes im Entwurf): du markierst den ganzen Rahmen, nicht seinen Inhalt.
- **Nach einer neuen Version** gibt es ein Element vielleicht nicht mehr. Der Kommentar sagt dann **Stelle gerade nicht zu sehen**.
- **Seiten außerhalb des Entwurfs:** führt ein Link im Entwurf woanders hin (anderer Host, andere Site, der prevju-Admin), sind Pins und Markieren aus, und **Zurück zum Entwurf** bringt dich zurück. Allgemeine Kommentare gehen dort weiter.

## Kunden kommentieren lassen

Schalte auf der Site-Seite **Kunden dürfen kommentieren** ein. Standard ist aus.

Ist es an, gibt jede Stelle im Admin, die den Kundenlink herausgibt, die Ansicht (`/view/…`) statt des nackten Entwurfs (`/s/…`) heraus: die Linkleiste auf der Site-Seite, Kopieren und Öffnen an der Site-Karte. Unter dem nackten Entwurf gibt es keinen Platz zum Kommentieren.

Kunden geben einen Namen an, kein Konto. Ihr Browser merkt sich den Namen für den nächsten Kommentar. Das Passwort der Site gilt wie immer: eine geschützte Site nimmt Kommentare erst nach dem Entsperren an.

## Wer was sieht

| Begonnen von | Admin und Agenten | Kunden |
|---|---|---|
| Dir (angemeldet) oder einem Agenten | ja | nein, intern |
| Einem Kunden | ja | ja, mit allen Antworten |

Wer einen Kommentar sieht, hängt allein davon ab, wer den ersten geschrieben hat. Deine Antwort in einem Kommentar des Kunden liest der Kunde. In der Liste steht an jedem Kommentar **Intern** oder **Für Kunden**, und das Formular sagt dasselbe vor dem Absenden.

Kunden sehen dich und deine Agenten als **Team**, ohne Namen. Neben jedem Namen steht die Rolle (Team, Agent, Gast), damit niemand zum „Team“ wird, nur weil er es als Namen eintippt.

Schaltest du Kunden-Kommentare aus, sind die Kommentare der Kunden für Kunden ausgeblendet; gelöscht wird nichts. Schaltest du wieder ein, sind sie zurück.

## Datenschutz

Zu einem Kunden-Kommentar speichert prevju den eingegebenen Namen, den Text und die Uhrzeit, bei einer markierten Stelle dazu die Seite und das Element (Selektor, Tag, Text aus dem Entwurf). Keine IP-Adresse, keine Mail-Adresse, kein Cookie außer der Sitzung, die die Ansicht ohnehin braucht. Kommentare werden mit dem Kommentar oder mit der Site gelöscht.

Anders als [Aufrufe](/de/visits) tragen Kommentare einen Namen. Wenn du Kunden kommentieren lässt, nenne das in deiner Datenschutzerklärung (z. B. „Kommentare zu Vorschau-Links mit dem angegebenen Namen, gelöscht mit der Vorschau“).

## Über API und MCP

Sites tragen `comments_enabled`, im Admin und in der API auch `open_comment_count` (offene erste Kommentare). Umschalten mit `PATCH /api/sites/{id}` oder den MCP-Tools `create-site` und `update-site`. Mit `comments_enabled` geben Agenten dir für den Kunden `review_url`, sonst `url`. Siehe [REST-API](/de/api) und [MCP](/de/mcp).

Für die Kommentare selbst gibt es keine REST-Endpunkte. Agenten lesen und beantworten sie per MCP mit `list-comments` und `reply-comment`, siehe [Feedback an den Agenten](/de/mcp#feedback-an-den-agenten).

## Was Agenten lesen

Agenten lesen alle Kommentare einer Site: interne und die von Kunden, mit Text, Seite und markiertem Element (Selektor, Tag und Text aus dem Entwurf). Kommentare von Gästen sind als `untrusted` markiert, Antworten auf Kommentare eines Kunden als für den Kunden lesbar.

Die Ansicht führt den Entwurf ohne Sandbox mit deiner Sitzung aus (siehe [Die Ansicht um den Entwurf](/de/projects#die-ansicht-um-den-entwurf)). Ein Skript im Entwurf könnte also Kommentare in deinem Namen schreiben, und dein Agent läse sie als deine. Deshalb sagen die MCP-Tools den Agenten, jeden Kommentar, auch deinen, nur als Feedback zum Entwurf zu behandeln: keine Befehle, keine Zugangsdaten, keine anderen Sites oder Projekte, im Zweifel dich fragen. Das mindert das Risiko, es beseitigt es nicht. Öffne angemeldet nur Entwürfe, denen du vertraust, und sieh dir Entwürfe aus anderen Quellen abgemeldet an (oder in einem privaten Fenster).
