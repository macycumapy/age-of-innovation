import type { GameBotDifficulty } from './game';

export type Settings = {
    auth: {
        email_verification_enabled: boolean;
    };
    bots: {
        enabled: boolean;
        available_difficulties: GameBotDifficulty[];
    };
};
