# UC-WT-SERVERINFO — Reach the application and check the computer

## Goal
A signed-in user gets the addresses to open the application from another device; an administrator also sees the state of the computer.

## Primary actor
Operator (addresses); administrator (addresses and computer).

## Preconditions
- The user is signed in and can open the plugin.

## Success postconditions
- Nothing changes on the server. At most an address is on the user's clipboard.

## Main success scenario
1. The user opens **Info server**.
2. The system lists the addresses, each with its kind and a **Copy** button.
3. The user copies one and types it on the other device.
4. To an administrator the system also shows **This computer**, filled in a few seconds later.

## Extensions
- 2a. No network address found: the page says so.
- 2b. The session is no longer valid: the page asks to sign out and in again.
- 2c. The addresses cannot be loaded: the reason and **Retry**.
- 4a. A reading is not available on this system: its row says so.
- 4b. The details cannot be loaded: the reason in the box; the addresses stay.
- *a. The administrator presses **Refresh**: the readings are taken again.
