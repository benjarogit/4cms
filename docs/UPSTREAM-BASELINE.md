# Upstream baseline

[Deutsch](UPSTREAM-BASELINE.de.md)

| Evidence | Observed on 2026-12-03 |
| --- | --- |
| Local archive | `/home/benny/Downloads/4images1.11.zip`, 1,746,394 bytes |
| SHA-256 | `8ec67c2190eb87fe18f332bc5d518631eab64aadefa6df35520325db3095be6e` |
| Upstream | Annotated tag `v1.11.0`, resolved to `ed63ba31e61710f753e43f91c707a4500c7833b5` |
| Comparison | Verified ZIP CRCs and compared each ZIP file with the same relative path in a Git archive of the tag. 517 files on each side, zero added, missing or different file bytes. |
| Fork | Public GitHub fork. Its `master` and upstream `master` resolved to the tag's commit. |

The supplied archive is the retained original baseline. The temporary upstream Git comparison was disposed of. The project stages a usable local tree from the original in `.local/site`, outside Git. The archive digest verifies identity with the tested input. The comparison covered regular file paths and bytes.

The archive and tag carry the same bundled English and German license files. Those terms allow modifications for one's own use, require preservation of the 4images name and notices, and require express written consent for distribution of an unmodified or modified copy. Commercial use requires a commercial license. The usage grant also limits concurrent use across domains. Review patches and source transformations individually. The local authoring branch starts with suite-owned files and uses disabled push URLs. Publishing that branch in the existing fork would leave the inherited history publicly accessible.

The source of the original application, templates, bundled images and CAPTCHA font files stays in local input or generated trees. Before redistribution, record explicit rights for any included third-party asset. The initial local Docker images are build inputs. [Official license](https://www.4homepages.de/license-agreement) · [4images release](https://github.com/4images/4images/tree/v1.11.0) · [4cms fork](https://github.com/benjarogit/4cms)
