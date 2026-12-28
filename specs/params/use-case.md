# Parameters page

The page where the parameters of a plugin are edited. The model (table, types, permissions,
API) is the framework's: `camila/specs/parameters/design.md`.

**Actors**: an administrator, who changes every parameter; another signed-in user, who changes
those declared `userWrite`, if the plugin puts the page where they can open it.

**Main case**: the user opens the page from the menu of a plugin, changes one or more fields
and saves. Each changed value is saved on its own; a refused one is reported beside its field.

**Alternative cases**: nothing to show; the list does not load (session, server); a value
points to a picture or print model that is no longer there, and stays as it is unless changed.
