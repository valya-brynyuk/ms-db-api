<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SpService\SpServiceInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class BrokerController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/v1/broker",
     *     summary="Get list of brokers by email",
     *     tags={"Broker"},
     *     @OA\Parameter(
     *         name="email",
     *         in="query",
     *         description="Broker email",
     *         required=true,
     *         @OA\Schema(
     *             type="string",
     *             format="email"
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Success",
     *         @OA\JsonContent(
     *              type="array",
     *              @OA\Items(
     *                  type="object",
     *                  @OA\Property(property="MatterNumber", type="integer", example=1),
     *                  @OA\Property(property="MatterDescription", type="string", example="Іван"),
     *                  @OA\Property(property="Client", type="string", example="ivan@example.com"),
     *                  @OA\Property(property="MatterOpened", type="string", example="ivan@example.com"),
     *                  @OA\Property(property="CaseType", type="string", example="ivan@example.com"),
     *                  @OA\Property(property="TitleDeedsReceived", type="string", example="ivan@example.com"),
     *                  @OA\Property(property="MortgageOfferReceived", type="string", example="ivan@example.com"),
     *                  @OA\Property(property="MatterCompleted", type="string", example="ivan@example.com"),
     *                  @OA\Property(property="MatterCancelled", type="string", example="ivan@example.com"),
     *                  @OA\Property(property="CaseHandler", type="string", example="ivan@example.com"),
     *                  @OA\Property(property="Progress", type="string", example="ivan@example.com"),
     *                  @OA\Property(property="AddText1", type="string", example="ivan@example.com"),
     *                  @OA\Property(property="AddText2", type="string", example="ivan@example.com"),
     *                  @OA\Property(property="AddText3", type="string", example="ivan@example.com"),
     *                  @OA\Property(property="AddDate1", type="string", example="ivan@example.com"),
     *                  @OA\Property(property="AddDate2", type="string", example="ivan@example.com"),
     *              )
     *          )
     *     )
     * )
     */
    public function index(SpServiceInterface $spService, Request $request)
    {
        $payload = $request->validate(['email' => 'required|email']);
        abort_unless(strcasecmp($payload['email'], $request->user()->email) === 0, Response::HTTP_FORBIDDEN);

        return response()->json($spService->spGetBrokerListing($payload['email']));
    }

    /**
     * @OA\Post(
     *     path="/api/v1/broker/check-user",
     *     summary="Check if user exists",
     *     tags={"Broker"},
     *     @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              required={"name","email"},
     *              @OA\Property(property="name", type="string", example="Evan"),
     *              @OA\Property(property="email", type="string", format="email", example="evan@example.com"),
     *              @OA\Property(property="password", type="string", format="password", example="12345678")
     *          )
     *      ),
     *     @OA\Response(
     *         response=200,
     *         description="Success",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="token", type="string"),
     *             @OA\Property(property="token_type", type="string", example="Bearer"),
     *             @OA\Property(property="expires_at", type="string", format="date-time")
     *         )
     *     ),
     *     @OA\Response(response=401, description="Invalid credentials")
     * )
     */
    public function checkUser(SpServiceInterface $spService, Request $request)
    {
        $payload = $request->validate([
            'email' => 'required',
            'password' => 'required',
        ]);

        $userExistsResponse = $spService->spGetCheckBrokerUser($payload['email'], $payload['password']);
        $userExists = $userExistsResponse[0]->UserExists ?? 0;
        if (!$userExists) {
            return response()->json([], Response::HTTP_UNAUTHORIZED);
        }

        // Brokers are verified by the stored procedure; the local record only owns the tokens.
        $email = Str::lower($payload['email']);
        $user = User::firstOrCreate(
            ['email' => $email],
            ['name' => $email, 'password' => Str::random(40)]
        );

        $user->tokens()->where('expires_at', '<', now())->delete();
        $expiresAt = now()->addHours(8);

        return response()->json([
            'token' => $user->createToken('broker', ['*'], $expiresAt)->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $expiresAt->toIso8601String(),
        ]);
    }
}
