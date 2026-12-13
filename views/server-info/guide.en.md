# Server info {#top}

How to reach the application from another device and, for administrators, the state of the computer it runs on.

## Addresses {#addresses}

The page lists the addresses to type in the browser of a tablet, phone or other PC on the same network. Press **Copy** to copy one.

- **In use** is the address you are using now (it is not listed when you work on the server itself);
- **Computer name** uses the name of the computer;
- **IP address** uses its network address. When there are several, try the ones starting with `192.168.` first: others may belong to virtual network cards.

Which one works depends on the network and on the firewall of the computer.

## This computer {#system}

Only an administrator sees this box: PHP version and memory limit, free space on the disk that holds the application, memory, processor load, size of the database and whether the program runs in a container. The readings take a few seconds. They are a snapshot: press **Refresh** to take them again. **Not available** means the system does not tell.

## When something is wrong {#problems}

- **The session is no longer valid. Sign out and in again.** Press **Sign out and in again**: reloading the page is not enough;
- **Could not load the data.** followed by the reason: press **Retry**.
