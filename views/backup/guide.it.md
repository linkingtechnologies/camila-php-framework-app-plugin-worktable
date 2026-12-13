# Backup {#top}

Scarica una copia dei dati: le schede dati come file Excel e, per gli amministratori, l'intera applicazione.

## Schede dati {#sheets}

C'è una riga per ogni scheda dati, con il numero di record. Una scheda vuota non si può selezionare.

Spunta le schede (la casella nell'intestazione le spunta tutte) e premi **Scarica selezionate**. Con una scheda scarichi il suo file Excel; con più schede un solo `.zip` che contiene un file per scheda. Le schede vengono preparate *una alla volta* e ogni riga dice **Scaricata** quando il suo file è pronto, oppure **Non scaricata** se non è riuscito.

Ogni file ha tutti i record e tutte le colonne della sua scheda.

## Intera applicazione {#application}

Questo riquadro lo vede solo un amministratore.

- **Dati e configurazioni (.zip)**: un file `.csv` per ogni tabella, utenti compresi, e la cartella `templates`;
- **File del database SQLite**: una copia coerente di tutto il database. C'è solo se l'applicazione usa SQLite.

Gli allegati non sono inclusi, e nemmeno il programma.

## Conservali al sicuro {#safety}

Questi file contengono dati personali, e quelli dell'amministratore anche le impronte delle password degli utenti. Conservali dove possono leggerli solo le persone autorizzate. Il ripristino di un backup sostituisce i dati presenti: va fatto da un amministratore.

## Se qualcosa non va {#problems}

- **La sessione non è più valida. Esci e rientra.** Premi **Esci e rientra**: ricaricare la pagina non basta;
- **Impossibile caricare i dati.** seguito dal motivo: premi **Riprova**.
