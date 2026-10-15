<!-- LOVABLE:BEGIN -->
> [!IMPORTANT]
> This project is connected to [Lovable](https://lovable.dev). Avoid rewriting
> published git history — force pushing, or rebasing/amending/squashing commits
> that are already pushed — as it rewrites history on Lovable's side and the
> user will likely lose their project history.
>
> Commits you push to the connected branch sync back to Lovable and show up in
> the editor, so keep the branch in a working state.
<!-- LOVABLE:END -->

- Define visual roles in the global CSS tokens and use the shared Button and Input controls, so the login stays consistent with future pages.
- The index route is the public login screen; keep authentication disconnected until user-profile and username credential requirements are confirmed, so no fake successful sessions are created.
