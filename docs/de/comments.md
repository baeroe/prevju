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

Zu einem Kunden-Kommentar speichert prevju den eingegebenen Namen, den Text und die Uhrzeit. Keine IP-Adresse, keine Mail-Adresse, kein Cookie außer der Sitzung, die die Ansicht ohnehin braucht. Kommentare werden mit dem Kommentar oder mit der Site gelöscht.

Anders als [Aufrufe](/de/visits) tragen Kommentare einen Namen. Wenn du Kunden kommentieren lässt, nenne das in deiner Datenschutzerklärung (z. B. „Kommentare zu Vorschau-Links mit dem angegebenen Namen, gelöscht mit der Vorschau“).

## Über API und MCP

Sites tragen `comments_enabled`, im Admin und in der API auch `open_comment_count` (offene erste Kommentare). Umschalten mit `PATCH /api/sites/{id}` oder den MCP-Tools `create-site` und `update-site`. Mit `comments_enabled` geben Agenten dir für den Kunden `review_url`, sonst `url`. Siehe [REST-API](/de/api) und [MCP](/de/mcp).
