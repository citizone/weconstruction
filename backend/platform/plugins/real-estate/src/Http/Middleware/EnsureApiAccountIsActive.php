<?php

namespace Botble\RealEstate\Http\Middleware;

use Botble\Base\Http\Responses\BaseHttpResponse;
use Botble\RealEstate\Models\Account;
use Closure;
use Illuminate\Http\Request;

/**
 * API sibling of EnsureAccountIsNotBlocked + EnsureAccountIsApproved.
 *
 * The web versions redirect to the login/pending screens; a stateless API client has no
 * session to redirect, so this returns a JSON 403 instead. The Sanctum guard already
 * rejects unauthenticated requests (401) upstream, so here we only enforce the block and
 * approval gates. GET account/status is intentionally left OUTSIDE this middleware so a
 * pending/blocked agent can still discover why they are gated.
 */
class EnsureApiAccountIsActive
{
    public function handle(Request $request, Closure $next)
    {
        /** @var Account $account */
        $account = $request->user();

        if ($account && $account->blocked_at) {
            $message = trans('plugins/real-estate::account.blocked_account_message');

            if ($account->blocked_reason) {
                $message .= ' ' . trans('plugins/real-estate::account.blocked_reason_label', ['reason' => $account->blocked_reason]);
            }

            return (new BaseHttpResponse())
                ->setError()
                ->setCode(403)
                ->setData(['blocked' => true])
                ->setMessage($message)
                ->toApiResponse();
        }

        if ((bool) setting('real_estate_enable_account_verification', false) && $account && ! $account->approved_at) {
            return (new BaseHttpResponse())
                ->setError()
                ->setCode(403)
                ->setData(['pending_approval' => true])
                ->setMessage(trans('plugins/real-estate::account.pending_approval.title'))
                ->toApiResponse();
        }

        return $next($request);
    }
}
