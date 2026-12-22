Semonto Health Framework is a health endpoint provided by Semonto, our website and server monitoring tool. This framework can be used to get insight into the status of your PHP server and get alerted in case of issues. More info at [semonto.com/how-to/semonto-health-framework](https://semonto.com/how-to/semonto-health-framework).

Credits: Coding Mammoth BV

License: See [LICENSE](https://github.com/codingmammoth/ServerHealth/blob/main/LICENSE)

## Memory usage thresholds

The memory-usage check compares the used share of total memory on a 0-100
percentage scale. The default warning and error thresholds are 90% and 95%,
and each triggers at its threshold. An invalid threshold or a missing memory
reading is reported as an error. The result value remains the used memory in
megabytes.

## Tests

Run the focused memory-usage fixture with:

```bash
php tests/memory_usage_test.php
```
