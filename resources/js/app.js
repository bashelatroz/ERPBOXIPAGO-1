import './bootstrap';
import { clearToken, getMaquina, login } from './services/boxipagoApi';

window.boxipagoApi = {
    clearToken,
    getMaquina,
    login,
};
