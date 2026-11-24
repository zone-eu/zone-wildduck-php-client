# Environment variables

These optional settings come from the PHP process environment. The library
leaves env file loading to its host application.

| Variable | Default | Purpose |
| --- | --- | --- |
| `ZWPC_CURL_TIMEOUT` | `80` seconds with the default cURL client | Overrides the client's total cURL request timeout in seconds, including a timeout set on the client instance. |
| `WDPC_REQUEST_LOGGING` | Disabled | Set to the literal `true` to enable request and response logging. Log files can contain sensitive request data. |
| `WDPC_REQUEST_LOGGING_PATTERN` | Unset | PHP regular expression, including delimiters, matched against the full request URL before logging. Set it when enabling request logs. |
| `WDPC_REQUEST_LOGGING_DIRECTORY` | Unset | Writable directory for request logs. Required when logging is enabled. |
| `WDPC_REQUEST_LOGGING_FOLDER_PERMISSIONS` | `0755` | Permissions used when creating request-log directories. |
