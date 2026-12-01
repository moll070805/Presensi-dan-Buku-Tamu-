import hmac

import jwt
from fastapi import Depends, HTTPException, Request
from fastapi.security import HTTPAuthorizationCredentials, HTTPBearer
from sqlalchemy.orm import Session
from python_api.core.config import settings
from python_api.core.db import get_db
from python_api.models.tables import User

bearer = HTTPBearer(auto_error=False)

REQUIRED_CLAIMS = ("iss", "iat", "exp", "nbf", "sub", "jti")


def ok(data=None, message=None):
    out = {"success": True}
    if data is not None:
        out["data"] = data
    if message is not None:
        out["message"] = message
    return out


def fail(code, message, status=400, details=None):
    err = {"code": code, "message": message}
    if details is not None:
        err["details"] = details
    return {"success": False, "error": err}, status


def _user_from_token(token: str, db: Session) -> User:
    try:
        payload = jwt.decode(token, settings.jwt_secret, algorithms=["HS256"], options={"require": list(REQUIRED_CLAIMS)})
    except jwt.ExpiredSignatureError:
        raise HTTPException(status_code=401, detail={"success": False, "error": {"code": "TOKEN_EXPIRED", "message": "Token has expired"}})
    except jwt.InvalidTokenError:
        raise HTTPException(status_code=401, detail={"success": False, "error": {"code": "TOKEN_INVALID", "message": "Invalid token"}})
    user_id = payload.get("sub") or payload.get("user_id")
    user = db.query(User).filter(User.id == user_id).first()
    if not user:
        raise HTTPException(status_code=401, detail={"success": False, "error": {"code": "USER_NOT_FOUND", "message": "User pada token tidak ditemukan"}})
    if not user.is_active:
        raise HTTPException(status_code=403, detail={"success": False, "error": {"code": "ACCOUNT_DEACTIVATED", "message": "User account is deactivated"}})
    return user


def get_current_user(creds: HTTPAuthorizationCredentials = Depends(bearer), db: Session = Depends(get_db)) -> User:
    if not creds or not creds.credentials:
        raise HTTPException(status_code=401, detail={"success": False, "error": {"code": "TOKEN_ABSENT", "message": "Token not provided"}})
    return _user_from_token(creds.credentials, db)


def require_roles(*roles):
    def _check(user: User = Depends(get_current_user)) -> User:
        if user.role not in roles:
            raise HTTPException(status_code=403, detail={"success": False, "error": {"code": "FORBIDDEN", "message": "Insufficient permissions"}})
        return user
    return _check


def require_roles_or_sync(*roles):
    def _check(request: Request, db: Session = Depends(get_db), creds: HTTPAuthorizationCredentials = Depends(bearer)):
        given = request.headers.get("X-Sync-Secret", "") or ""
        if settings.sync_secret and given and hmac.compare_digest(given, settings.sync_secret):
            return None
        if not creds or not creds.credentials:
            raise HTTPException(status_code=401, detail={"success": False, "error": {"code": "TOKEN_ABSENT", "message": "Token not provided"}})
        user = _user_from_token(creds.credentials, db)
        if user.role not in roles:
            raise HTTPException(status_code=403, detail={"success": False, "error": {"code": "FORBIDDEN", "message": "Insufficient permissions"}})
        return user
    return _check
