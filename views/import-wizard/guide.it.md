# Importa esempi {#top}

Questa pagina riempie le schede dati con i file di esempio distribuiti dai plugin installati, per provare l'applicazione o fare formazione. È riservata agli amministratori. Non usarla su un'installazione già in uso: l'importazione aggiunge righe, non le sostituisce.

## L'elenco {#list}

C'è una riga per ogni scheda dati. **Scheda dati** è il suo nome, **File esempio** il file che vi verrà caricato, con il plugin da cui viene, e **Stato** che cosa è successo. Una scheda senza file di esempio mostra solo un trattino e non si può selezionare.

Un'etichetta come **N record** accanto a un file vuol dire che la scheda ha già dei dati. Quando la selezioni, un avviso la elenca: **Queste schede contengono già dei dati. L'import aggiungerà nuovi record:**

Se nessun plugin ha esempi per le tue schede, lo dice un messaggio. Un plugin li fornisce nella sua cartella `examples/<lingua>/`, un file per scheda, chiamato `NOME SCHEDA_descrizione.xlsx`.

## Importare {#import}

Spunta le schede e premi **Importa**. Vengono caricate *una alla volta*; quelle in attesa dicono **In coda**. Per ognuna compare quante righe sono entrate, per esempio **Importati: N**.

Quando qualche riga non è entrata, lo stato dice **non importati: N**, oppure **nessuna riga letta su N: controlla le intestazioni del file** quando non è stato riconosciuto niente (di solito le intestazioni del file non combaciano con le colonne della scheda). In quel caso svuota la scheda, ricarica la pagina e importa di nuovo: importando due volte senza svuotarla, le righe si aggiungono due volte.

## Se qualcosa non va {#problems}

- **Questa pagina è riservata agli amministratori.** Entra con un utente amministratore;
- **La sessione non è più valida. Esci e rientra.** Premi **Esci e rientra**: ricaricare la pagina non basta;
- **Impossibile caricare i dati.** seguito dal motivo: premi **Riprova**.
