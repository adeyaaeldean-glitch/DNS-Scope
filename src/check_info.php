<?php
// name => [points, what it means, how it passes, how to improve]. The scoring itself is in score.php.
const CHECK_INFO = [
    'SPF' => [20, 'Lists the servers allowed to send email for this domain.', 'Exactly one SPF record that does not allow all senders.', 'Publish one v=spf1 record ending in -all or ~all.'],
    'DMARC' => [20, 'Tells receivers what to do with email that fails sender checks.', 'p=quarantine or p=reject earns 20; one weaker record earns 10.', 'Start with p=none to monitor, then tighten the policy.'],
    'DNSSEC' => [15, 'Signs DNS answers so they cannot be quietly forged.', 'The resolver validated at least one answer for the domain.', 'Enable it at your DNS provider and registrar.'],
    'CAA' => [10, 'Limits which authorities may issue certificates.', 'A CAA record on the domain or a parent.', 'Name the certificate authorities you use.'],
    'Name server redundancy' => [10, 'A second name server keeps the domain reachable if one fails.', 'At least two name servers.', 'Add another name server through your DNS provider.'],
    'MX records' => [10, 'Name the servers that receive email.', 'An MX record. Not applicable without mail service.', 'Add MX records, or a null MX if the domain takes no mail.'],
    'TTL values' => [5, 'Set how long answers may be cached.', 'No observed TTL under 60 seconds.', 'Raise very short TTLs unless you are changing records.'],
    'IPv6' => [5, 'Lets visitors connect over the newer internet protocol.', 'At least one AAAA record.', 'Add AAAA records if your host supports IPv6.'],
    'Reverse DNS' => [5, 'Maps the server address back to a host name.', 'The first IPv4 address has a PTR record.', 'Ask your host to set the PTR record.'],
];
