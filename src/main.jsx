import React, { useEffect, useMemo, useState } from "react";
import { createRoot } from "react-dom/client";
import { BookOpen, LogOut, Moon, Printer, Search, ShoppingCart, Sun, User } from "lucide-react";
import "./styles.css";

const money = (amount) =>
  new Intl.NumberFormat("en-PH", {
    style: "currency",
    currency: "PHP",
  }).format(Number(amount || 0));

async function api(path, options = {}) {
  const response = await fetch(`/api/${path}`, {
    credentials: "include",
    headers: {
      "Content-Type": "application/json",
      ...(options.headers || {}),
    },
    ...options,
  });
  const data = await response.json().catch(() => {
    throw new Error("The API returned an invalid response. Check the backend logs.");
  });
  if (!response.ok || data.ok === false) {
    throw new Error(data.error || "Request failed.");
  }
  return data;
}

function App() {
  const [theme, setTheme] = useState(() => localStorage.getItem("bookhaven_theme") || "light");
  const [books, setBooks] = useState([]);
  const [user, setUser] = useState(null);
  const [cart, setCart] = useState([]);
  const [query, setQuery] = useState("");
  const [view, setView] = useState({ name: "shop" });
  const [toast, setToast] = useState("");
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    document.documentElement.dataset.theme = theme;
    localStorage.setItem("bookhaven_theme", theme);
  }, [theme]);

  useEffect(() => {
    Promise.all([api("books.php"), api("session.php")])
      .then(([bookData, sessionData]) => {
        setBooks(bookData.books || []);
        setUser(sessionData.user);
      })
      .catch((error) => setToast(error.message))
      .finally(() => setLoading(false));
  }, []);

  useEffect(() => {
    if (!toast) return;
    const timer = window.setTimeout(() => setToast(""), 2800);
    return () => window.clearTimeout(timer);
  }, [toast]);

  const cartDetails = useMemo(() => {
    const items = cart
      .map((line) => {
        const book = books.find((item) => item.id === line.bookId);
        if (!book) return null;
        return {
          book,
          quantity: line.quantity,
          lineTotal: book.price * line.quantity,
        };
      })
      .filter(Boolean);
    const subtotal = items.reduce((sum, item) => sum + item.lineTotal, 0);
    const discountRate = user?.isMember ? 0.15 : 0;
    const total = subtotal - subtotal * discountRate;
    return { items, subtotal, discountRate, total };
  }, [books, cart, user]);

  const filteredBooks = useMemo(() => {
    const term = query.trim().toLowerCase();
    if (!term) return books;
    return books.filter((book) =>
      [book.title, book.author, book.category].some((value) => value.toLowerCase().includes(term)),
    );
  }, [books, query]);

  const groupedBooks = useMemo(() => {
    return filteredBooks.reduce((groups, book) => {
      groups[book.category] ||= [];
      groups[book.category].push(book);
      return groups;
    }, {});
  }, [filteredBooks]);

  function addToCart(bookId, quantity = 1) {
    setCart((current) => {
      const existing = current.find((item) => item.bookId === bookId);
      if (existing) {
        return current.map((item) =>
          item.bookId === bookId ? { ...item, quantity: item.quantity + quantity } : item,
        );
      }
      return [...current, { bookId, quantity }];
    });
    setToast("Book added to cart.");
  }

  function updateCart(bookId, quantity) {
    setCart((current) =>
      current.map((item) => (item.bookId === bookId ? { ...item, quantity: Math.max(1, quantity) } : item)),
    );
  }

  function removeFromCart(bookId) {
    setCart((current) => current.filter((item) => item.bookId !== bookId));
  }

  async function refreshUser() {
    const data = await api("session.php");
    setUser(data.user);
  }

  async function logout() {
    await api("logout.php", { method: "POST", body: "{}" });
    setUser(null);
    setView({ name: "shop" });
    setToast("Logged out.");
  }

  if (loading) {
    return <div className="app-loading">Opening Book Haven...</div>;
  }

  return (
    <>
      <header className="topbar">
        <button className="brand" type="button" onClick={() => setView({ name: "shop" })}>
          <BookOpen size={22} />
          Book Haven
        </button>
        <nav>
          <button className={view.name === "shop" ? "active" : ""} onClick={() => setView({ name: "shop" })}>
            Shop
          </button>
          <button className={view.name === "history" ? "active" : ""} onClick={() => setView({ name: "history" })}>
            My Transactions
          </button>
          {user?.role === "admin" && (
            <button className={view.name === "admin" ? "active" : ""} onClick={() => setView({ name: "admin" })}>
              Admin
            </button>
          )}
          {user ? (
            <>
              <span className="nav-user">
                <User size={16} /> {user.name}
              </span>
              <button onClick={logout}>
                <LogOut size={16} /> Logout
              </button>
            </>
          ) : (
            <button className={view.name === "auth" ? "active" : ""} onClick={() => setView({ name: "auth" })}>
              Login
            </button>
          )}
          <button className="icon-button" onClick={() => setTheme(theme === "dark" ? "light" : "dark")}>
            {theme === "dark" ? <Sun size={16} /> : <Moon size={16} />}
          </button>
        </nav>
      </header>

      {view.name === "shop" && (
        <ShopView
          books={books}
          groupedBooks={groupedBooks}
          query={query}
          setQuery={setQuery}
          user={user}
          cartDetails={cartDetails}
          addToCart={addToCart}
          updateCart={updateCart}
          removeFromCart={removeFromCart}
          setView={setView}
          setToast={setToast}
          clearCart={() => setCart([])}
        />
      )}
      {view.name === "book" && (
        <BookDetail book={books.find((book) => book.id === view.id)} addToCart={addToCart} setView={setView} />
      )}
      {view.name === "auth" && <AuthView setUser={setUser} setToast={setToast} setView={setView} refreshUser={refreshUser} />}
      {view.name === "history" && <OrdersView setView={setView} />}
      {view.name === "admin" && <AdminView setView={setView} />}
      {view.name === "receipt" && <ReceiptView orderId={view.id} />}

      {toast && <div className="toast">{toast}</div>}
    </>
  );
}

function ShopView({
  books,
  groupedBooks,
  query,
  setQuery,
  user,
  cartDetails,
  addToCart,
  updateCart,
  removeFromCart,
  setView,
  setToast,
  clearCart,
}) {
  const newReleases = books.filter((book) => book.isNewRelease).slice(0, 5);
  const bestSellers = books.filter((book) => book.isBestseller).slice(0, 5);

  return (
    <main className="shop-layout">
      <section className="panel shop-panel">
        <div className="page-title-row">
          <div>
            <h1>Welcome to Book Haven</h1>
            <p className="muted">React storefront, PHP functions, and persistent database records.</p>
          </div>
          {user?.isMember && <span className="badge">Member discount active</span>}
        </div>

        <label className="searchbar">
          <Search size={18} />
          <input value={query} onChange={(event) => setQuery(event.target.value)} placeholder="Search books, authors, categories" />
        </label>

        <div className="info-grid">
          <InfoList title="New Releases" books={newReleases} setView={setView} />
          <InfoList title="Bestsellers" books={bestSellers} setView={setView} />
        </div>

        <div className="book-grid">
          {Object.entries(groupedBooks).map(([category, categoryBooks]) => (
            <React.Fragment key={category}>
              <h2 className="category-title">{category}</h2>
              {categoryBooks.map((book) => (
                <BookCard key={book.id} book={book} addToCart={addToCart} setView={setView} />
              ))}
            </React.Fragment>
          ))}
        </div>
      </section>

      <CartPanel
        user={user}
        cartDetails={cartDetails}
        updateCart={updateCart}
        removeFromCart={removeFromCart}
        setView={setView}
        setToast={setToast}
        clearCart={clearCart}
      />
    </main>
  );
}

function InfoList({ title, books, setView }) {
  return (
    <section className="info-card">
      <h2>{title}</h2>
      {books.map((book) => (
        <button key={book.id} type="button" onClick={() => setView({ name: "book", id: book.id })}>
          {book.title}
        </button>
      ))}
    </section>
  );
}

function BookCard({ book, addToCart, setView }) {
  const [quantity, setQuantity] = useState(1);

  return (
    <article className="book-card">
      <button className="book-cover-button" type="button" onClick={() => setView({ name: "book", id: book.id })}>
        <img src={book.imageUrl} alt={`${book.title} cover`} />
      </button>
      <h3>{book.title}</h3>
      <p className="muted">{book.author}</p>
      <strong>{money(book.price)}</strong>
      <label>
        Qty
        <input type="number" min="1" value={quantity} onChange={(event) => setQuantity(Number(event.target.value))} />
      </label>
      <button onClick={() => addToCart(book.id, Math.max(1, quantity))}>Add to Cart</button>
    </article>
  );
}

function CartPanel({ user, cartDetails, updateCart, removeFromCart, setView, setToast, clearCart }) {
  const [payment, setPayment] = useState("");
  const [busy, setBusy] = useState(false);

  async function checkout() {
    if (!user) {
      setView({ name: "auth" });
      return;
    }
    setBusy(true);
    try {
      const result = await api("checkout.php", {
        method: "POST",
        body: JSON.stringify({
          items: cartDetails.items.map((item) => ({ bookId: item.book.id, quantity: item.quantity })),
          payment: Number(payment),
        }),
      });
      clearCart();
      setPayment("");
      setView({ name: "receipt", id: result.orderId });
      setToast("Transaction complete.");
    } catch (error) {
      setToast(error.message);
    } finally {
      setBusy(false);
    }
  }

  return (
    <aside className="panel cart-panel">
      <h2>
        <ShoppingCart size={22} /> Cart
      </h2>
      {cartDetails.items.length === 0 ? (
        <p className="muted">Your cart is empty.</p>
      ) : (
        <div className="cart-list">
          {cartDetails.items.map((item) => (
            <article className="cart-item" key={item.book.id}>
              <div>
                <h3>{item.book.title}</h3>
                <p>{money(item.book.price)} each</p>
              </div>
              <strong>{money(item.lineTotal)}</strong>
              <div className="cart-actions">
                <input
                  type="number"
                  min="1"
                  value={item.quantity}
                  onChange={(event) => updateCart(item.book.id, Number(event.target.value))}
                />
                <button className="ghost" onClick={() => removeFromCart(item.book.id)}>
                  Remove
                </button>
              </div>
            </article>
          ))}
        </div>
      )}
      <div className="totals">
        <p>Subtotal <strong>{money(cartDetails.subtotal)}</strong></p>
        <p>Discount <strong>{Math.round(cartDetails.discountRate * 100)}%</strong></p>
        <p>Total <strong>{money(cartDetails.total)}</strong></p>
      </div>
      {!user && <p className="muted">Log in before checkout so PHP can save your transaction.</p>}
      <input type="number" min="0" step="0.01" value={payment} onChange={(event) => setPayment(event.target.value)} placeholder="Payment amount" />
      <button disabled={busy || cartDetails.items.length === 0} onClick={checkout}>
        Finish Transaction
      </button>
    </aside>
  );
}

function BookDetail({ book, addToCart, setView }) {
  const [quantity, setQuantity] = useState(1);

  if (!book) {
    return (
      <main className="single-panel">
        <div className="panel">Book not found.</div>
      </main>
    );
  }

  return (
    <main className="single-panel">
      <section className="panel detail-panel">
        <div className="detail-media">
          <img src={book.imageUrl} alt={`${book.title} cover`} />
          <div className="buy-box">
            <strong>{money(book.price)}</strong>
            <label>
              Quantity
              <input type="number" min="1" value={quantity} onChange={(event) => setQuantity(Number(event.target.value))} />
            </label>
            <button onClick={() => addToCart(book.id, Math.max(1, quantity))}>Add to Cart</button>
          </div>
        </div>
        <div className="detail-copy">
          <div className="badges">
            <span className="badge">{book.category}</span>
            {book.isNewRelease && <span className="badge secondary">New Release</span>}
            {book.isBestseller && <span className="badge secondary">Bestseller</span>}
          </div>
          <h1>{book.title}</h1>
          <p className="muted">by {book.author}</p>
          <p className="tagline">{book.tagline}</p>
          <h2>Overview</h2>
          <p className="overview">{book.overview}</p>
        </div>
        <button className="back-link" onClick={() => setView({ name: "shop" })}>
          Back to Shop
        </button>
      </section>
    </main>
  );
}

function AuthView({ setUser, setToast, setView }) {
  const [mode, setMode] = useState("login");
  const [form, setForm] = useState({ name: "", email: "", password: "", isMember: true });

  async function submit(event) {
    event.preventDefault();
    try {
      const result = await api(mode === "login" ? "login.php" : "register.php", {
        method: "POST",
        body: JSON.stringify(form),
      });
      setUser(result.user);
      setToast(mode === "login" ? "Logged in." : "Account created.");
      setView({ name: "shop" });
    } catch (error) {
      setToast(error.message);
    }
  }

  return (
    <main className="single-panel">
      <form className="panel auth-card" onSubmit={submit}>
        <h1>{mode === "login" ? "Login" : "Create Account"}</h1>
        {mode === "register" && (
          <label>
            Name
            <input value={form.name} onChange={(event) => setForm({ ...form, name: event.target.value })} required />
          </label>
        )}
        <label>
          Email
          <input type="email" value={form.email} onChange={(event) => setForm({ ...form, email: event.target.value })} required />
        </label>
        <label>
          Password
          <input type="password" value={form.password} onChange={(event) => setForm({ ...form, password: event.target.value })} required minLength={6} />
        </label>
        {mode === "register" && (
          <label className="checkbox-row">
            <input type="checkbox" checked={form.isMember} onChange={(event) => setForm({ ...form, isMember: event.target.checked })} />
            Enroll as member
          </label>
        )}
        <button type="submit">{mode === "login" ? "Login" : "Register"}</button>
        <button className="ghost" type="button" onClick={() => setMode(mode === "login" ? "register" : "login")}>
          {mode === "login" ? "Create a customer account" : "Already have an account?"}
        </button>
      </form>
    </main>
  );
}

function OrdersView({ setView }) {
  const [orders, setOrders] = useState([]);
  const [message, setMessage] = useState("Loading transactions...");

  useEffect(() => {
    api("orders.php")
      .then((data) => {
        setOrders(data.orders);
        setMessage(data.orders.length ? "" : "No transactions yet.");
      })
      .catch((error) => setMessage(error.message));
  }, []);

  return (
    <main className="single-panel">
      <section className="panel">
        <h1>My Transactions</h1>
        {message && <p className="muted">{message}</p>}
        <div className="order-list">
          {orders.map((order) => (
            <article className="order-row" key={order.id}>
              <div>
                <h3>Order #{order.id}</h3>
                <p className="muted">{new Date(order.createdAt).toLocaleString()}</p>
              </div>
              <strong>{money(order.total)}</strong>
              <button onClick={() => setView({ name: "receipt", id: order.id })}>Receipt</button>
            </article>
          ))}
        </div>
      </section>
    </main>
  );
}

function AdminView({ setView }) {
  const [data, setData] = useState(null);
  const [message, setMessage] = useState("Loading admin dashboard...");

  useEffect(() => {
    api("admin.php")
      .then((result) => {
        setData(result);
        setMessage("");
      })
      .catch((error) => setMessage(error.message));
  }, []);

  return (
    <main className="single-panel">
      <section className="panel">
        <h1>Admin Dashboard</h1>
        {message && <p className="muted">{message}</p>}
        {data && (
          <>
            <div className="stats-grid">
              <Stat label="Total Earnings" value={money(data.stats.totalEarnings)} />
              <Stat label="Orders" value={data.stats.orderCount} />
              <Stat label="Customers" value={data.stats.customerCount} />
            </div>
            <div className="order-list">
              {data.orders.map((order) => (
                <article className="order-row" key={order.id}>
                  <div>
                    <h3>{order.customerName}</h3>
                    <p className="muted">{order.customerEmail}</p>
                  </div>
                  <strong>{money(order.total)}</strong>
                  <button onClick={() => setView({ name: "receipt", id: order.id })}>Receipt</button>
                </article>
              ))}
            </div>
          </>
        )}
      </section>
    </main>
  );
}

function Stat({ label, value }) {
  return (
    <div className="stat-card">
      <span>{label}</span>
      <strong>{value}</strong>
    </div>
  );
}

function ReceiptView({ orderId }) {
  const [receipt, setReceipt] = useState(null);
  const [message, setMessage] = useState("Loading receipt...");

  useEffect(() => {
    api(`receipt.php?id=${orderId}`)
      .then((data) => {
        setReceipt(data);
        setMessage("");
      })
      .catch((error) => setMessage(error.message));
  }, [orderId]);

  return (
    <main className="single-panel">
      <section className="panel receipt-panel">
        <h1>Receipt #{orderId}</h1>
        {message && <p className="muted">{message}</p>}
        {receipt && (
          <>
            <p className="muted">{new Date(receipt.order.createdAt).toLocaleString()}</p>
            <div className="receipt-items">
              {receipt.items.map((item) => (
                <div key={item.id}>
                  <span>{item.quantity} x {item.title}</span>
                  <strong>{money(item.lineTotal)}</strong>
                </div>
              ))}
            </div>
            <div className="totals">
              <p>Subtotal <strong>{money(receipt.order.subtotal)}</strong></p>
              <p>Discount <strong>{Math.round(receipt.order.discountRate * 100)}%</strong></p>
              <p>Total <strong>{money(receipt.order.total)}</strong></p>
              <p>Payment <strong>{money(receipt.order.payment)}</strong></p>
              <p>Change <strong>{money(receipt.order.changeDue)}</strong></p>
            </div>
            <button onClick={() => window.print()}>
              <Printer size={16} /> Print Receipt
            </button>
          </>
        )}
      </section>
    </main>
  );
}

createRoot(document.getElementById("root")).render(<App />);
