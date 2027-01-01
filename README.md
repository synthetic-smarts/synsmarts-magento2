# synsmarts magento2

The Magento 2 module the synsmarts platform installs into every Magento store
it hosts. This repository is a read-only mirror of the exact bytes the
platform ships; it exists so you can inspect, test, and verify them.

## What's here

| Module | What it does |
|---|---|
| `app/code/Synsmarts/AwsCredentialsIsolation` | Replaces Magento's S3 remote-media credential provider (`Magento\AwsS3\Driver\CachedCredentialsProvider`) via a DI preference. Magento core caches temporary AWS credentials in the shared Magento cache under one fixed key; on infrastructure where the web, cron, and shell workloads run with different AWS identities, that lets one workload silently pick up another's credentials — causing intermittent `AccessDenied` on media and defeating per-workload least privilege. This module keeps credentials in a pod-local file cache keyed by the workload's own role, behind an STS client with 1 s connect and 2 s request timeouts. On Magento before 2.4.7, which has no cached provider and otherwise assumes the AWS role through an untimed STS call on every request, a DI preference replaces `Magento\AwsS3\Driver\AwsS3Factory` with a subclass that hands the S3 client the same pod-local chain. A few classes, DI config, and a registration file; no database schema, no setup patches, no admin UI. |

The platform injects this tree into your built store image at
`app/code/Synsmarts/AwsCredentialsIsolation` and the image build fails unless
the module is registered and its DI preference compiled. The provider it
replaces ships with `magento/module-aws-s3` 100.4.5 (Magento 2.4.7). A store
on an older release has no such provider, so its build replaces `etc/di.xml`
with `before-2.4.7/di.xml` (the AwsS3Factory preference), removes
`Driver/PodLocalCredentialsProvider.php`, prints
`AWS_CREDENTIALS_ISOLATION_FACTORY_PREFERENCE` in the build log, and fails unless
the preference is compiled. A store without `magento/module-aws-s3` has no S3
remote storage; its build removes the tree and prints
`AWS_CREDENTIALS_ISOLATION_SKIPPED_NO_AWS_S3`.

## Check the image your store runs

The platform's image build writes the file `.synsmarts/shims/synsmarts-magento2`
into your store image. It names the tag of this repository that holds the module
bytes the build injected, for example `shim-0123456789abcdef`. The name is a
digest of those bytes, so two images with the same module name the same tag. A
store without `magento/module-aws-s3` carries neither the module nor the file.

Your store's scheduled jobs run on the image your store serves. Add this command
as a scheduled job, save it, and choose **Run now**; the job's output is the
result. Then delete the job, because its schedule would run it again.

```sh
cd /var/www/html && t=$(cat .synsmarts/shims/synsmarts-magento2) && d=$(mktemp -d) && trap 'rm -rf "$d"' EXIT && git clone --quiet --depth 1 --branch "$t" https://github.com/synthetic-smarts/synsmarts-magento2 "$d" && m=app/code/Synsmarts/AwsCredentialsIsolation && if [ -f vendor/magento/module-aws-s3/Driver/CachedCredentialsProvider.php ] || [ -f vendor/mage-os/module-aws-s3/Driver/CachedCredentialsProvider.php ]; then [ -f $m/Driver/PodLocalAwsS3Factory.php ] || rm -f "$d/$m/Driver/PodLocalAwsS3Factory.php"; else mv "$d/$m/before-2.4.7/di.xml" "$d/$m/etc/di.xml" && rm -rf "$d/$m/before-2.4.7" "$d/$m/Driver/PodLocalCredentialsProvider.php"; fi && diff -r "$d/$m" $m && echo "verified: $t"
```

The command first makes the change to the published copy that the build made to
yours. On Magento 2.4.7 and later the build removes
`Driver/PodLocalAwsS3Factory.php`, which only older releases use. On an older
release it makes the two changes described above. Every other file, and on an
older release the factory your store runs, has to match the tag for the command
to print `verified`.

An image built before the platform added the file has none, and your next deploy
adds it. Run the command as a scheduled job only: your managed shell works on
your workspace, whose copies can be older than the image your store serves.

## Read-only mirror

Development happens in the synsmarts platform monorepo; every change there is
automatically published here, and each publish records the source commit.
Pushes and pull requests to this repository are not accepted — anything
pushed here directly is overwritten by the next publish. Bug reports and
questions are welcome as issues.

## License

MIT (see `LICENSE`).
