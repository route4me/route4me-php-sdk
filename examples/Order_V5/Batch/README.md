# Batch order changes

Set `ROUTE4ME_API_KEY` in the environment, install the Composer dependencies, and use order IDs from your account. From this directory, run the command for the change you intend to make.

| Command | Effect |
| --- | --- |
| `php UpdateOrders.php "Warehouse pickup" ORDER_ID_1 ORDER_ID_2` | Update the address alias of the supplied orders and display the number of order records returned. |
| `php UpdateOrdersByFilter.php "Warehouse pickup" ORDER_ID_1 ORDER_ID_2` | Submit an asynchronous alias update using an order-ID filter. |
| `php DeleteOrders.php ORDER_ID_1 ORDER_ID_2` | Delete the specified orders. |
